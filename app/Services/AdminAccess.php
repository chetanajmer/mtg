<?php

namespace App\Services;

use App\Models\Admin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Who may open what in the admin panel. Every admin page belongs to a section
 * (config/admin_permissions.php) and to a level: view, edit or delete.
 */
class AdminAccess
{
    /** Controller methods that only show something. Anything not recognised counts as edit. */
    private const VIEW = '/^(index|live|quoteLogo|show\w*|list\w*|find\w*|get\w+|export\w*|products|appliances|accessories|banners|small_banners_section\d|cms|seosettings|header|footerlevel1|fsection\d|homepage|addprivacy|addreturn|addshippment|tierPricing|shipping|weightshipping|weightfind|color|subscribers|\w+_report|abandoned_order|abandoned_orderdetails|visited_page|mostvisitedpage|usersbydate|category_section|tag_section|content_section|storeaboutus|storecontactus|divisions|availableOrders|recommendations|pictures|search_monthly|search_yearly|orderdetails|printinvoice|storeuser)$/';

    /** Deletes a whole record; removing one picture or filter while editing is an edit. */
    private const DELETE = '/^(delete|destroy|weightdelete|bulkdelete|dobulkdelete)/';
    private const PART_DELETE = '/(image\d*|thumbnail|banner|logo|service|installation|filter)$/';

    private static array $admins = [];
    private static ?array $levels = null;

    /** Section a path belongs to: a config key, 'superadmin', or null when every admin may open it. */
    public static function section(string $path): ?string
    {
        $path = trim($path, '/');
        if (Str::is(config('admin_permissions.superadmin_paths'), $path)) {
            return 'superadmin';
        }
        foreach (config('admin_permissions.sections') as $key => $section) {
            if (Str::is($section['paths'], $path)) {
                return $key;
            }
        }

        return null;
    }

    /** Level needed for a route: view, edit or delete. */
    public static function level(string $uri, ?string $action): string
    {
        $action = (string) $action;
        if (preg_match(self::DELETE, $action) && !preg_match(self::PART_DELETE, $action)) {
            return 'delete';
        }
        // Some controllers use index/show for their "add new" form
        if (preg_match('/^(add|show-slider)/', $uri) && !preg_match('/^(addprivacy|addreturn|addshippment)$/', $uri)) {
            return 'edit';
        }
        // The Edit Order page has no read-only form
        if (Str::startsWith($uri, 'admin/orders/edit-products')) {
            return 'edit';
        }

        return preg_match(self::VIEW, $action) ? 'view' : 'edit';
    }

    public static function admin($id): ?Admin
    {
        if (!$id) {
            return null;
        }
        if (!array_key_exists($id, self::$admins)) {
            $admin = Admin::find($id);
            if ($admin && $admin->role_id) {
                $admin->load('adminRole');
            }
            self::$admins[$id] = $admin;
        }

        return self::$admins[$id];
    }

    /** Whether an admin has a permission, e.g. can($id, 'orders', 'edit'). */
    public static function can($adminId, string $section, string $level = 'view'): bool
    {
        $admin = self::admin($adminId);
        if (!$admin) {
            return false;
        }
        if ($admin->isSuperAdmin()) {
            return true;
        }
        if ($section === 'superadmin') {
            return false;
        }
        if ($admin->role_id) {
            return $admin->adminRole ? $admin->adminRole->has("$section.$level") : false;
        }

        // No role yet: the old on/off columns, which opened a section completely
        return $admin->{config("admin_permissions.sections.$section.legacy")} === 'on';
    }

    /** Whether an admin may open a path (used for menu items and links, so GET). */
    public static function canOpen($adminId, string $path): bool
    {
        $section = self::section($path);
        if (!$section) {
            return true;
        }
        try {
            $route = Route::getRoutes()->match(\Illuminate\Http\Request::create('/' . trim($path, '/')));
            $level = self::level($route->uri(), $route->getActionMethod());
        } catch (\Throwable $e) {
            $level = 'view';
        }

        return self::can($adminId, $section, $level);
    }

    /** Levels each section really has, read from the routes, e.g. ['reports' => ['view'], ...] */
    public static function sectionLevels(): array
    {
        if (self::$levels !== null) {
            return self::$levels;
        }
        $found = [];
        foreach (self::adminRoutes() as [$route, $section, $level]) {
            $found[$section][$level] = true;
        }
        $levels = [];
        foreach (array_keys(config('admin_permissions.sections')) as $section) {
            $levels[$section] = array_values(array_filter(['view', 'edit', 'delete'], fn ($l) => isset($found[$section][$l])));
        }

        return self::$levels = $levels;
    }

    /** Keep only real permissions, and add the "view" that edit, delete and dependent sections rely on. */
    public static function clean(array $permissions): array
    {
        $levels = self::sectionLevels();
        $keep = [];
        foreach ($permissions as $permission) {
            [$section, $level] = array_pad(explode('.', (string) $permission, 2), 2, '');
            if (!in_array($level, $levels[$section] ?? [], true)) {
                continue;
            }
            $keep["$section.$level"] = true;
            if (in_array('view', $levels[$section], true)) {
                $keep["$section.view"] = true;
            }
            if ($needs = config("admin_permissions.sections.$section.needs")) {
                $keep["$needs.view"] = true;
            }
        }

        return array_keys($keep);
    }

    /** Permissions of a default role from its short form, e.g. ['*' => 'view'] */
    public static function expand(array $access): array
    {
        $upTo = ['view' => ['view'], 'edit' => ['view', 'edit'], 'all' => ['view', 'edit', 'delete']];
        $out = [];
        foreach (self::sectionLevels() as $section => $levels) {
            $give = $access[$section] ?? $access['*'] ?? null;
            foreach ($give ? array_intersect($levels, $upTo[$give]) : [] as $level) {
                $out[] = "$section.$level";
            }
        }

        return self::clean($out);
    }

    /** URL patterns (JS regex) this admin may not use, so the panel can hide those buttons: ['GET' => [...], 'POST' => [...]] */
    public static function deniedUrls($adminId): array
    {
        $denied = ['GET' => [], 'POST' => []];
        $admin = self::admin($adminId);
        if (!$admin || $admin->isSuperAdmin()) {
            return $denied;
        }
        foreach (self::adminRoutes() as [$route, $section, $level, $wheres]) {
            if (self::can($adminId, $section, $level)) {
                continue;
            }
            $regex = '';
            foreach (preg_split('/(\{[^}]+\})/', $route->uri(), -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
                if (preg_match('/^\{(\w+)\??\}$/', $part, $m)) {
                    $regex .= '(?:' . ($wheres[$m[1]] ?? '[^/]+') . ')';
                } else {
                    $regex .= preg_quote($part);
                }
            }
            foreach (array_intersect(['GET', 'POST'], $route->methods()) as $method) {
                $denied[$method][] = $regex;
            }
        }

        return $denied;
    }

    /** Every admin route that needs a permission: [route, section, level] */
    private static function adminRoutes(): array
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            if (!in_array('admin.permission', $route->gatherMiddleware(), true)) {
                continue;
            }
            // Parameters limited to fixed words (invoice type) are filled in, the rest get a number
            $path = preg_replace_callback('/\{(\w+)\??\}/', function ($m) use ($route) {
                $where = $route->wheres[$m[1]] ?? '';

                return preg_match('/^[a-z]+(\|[a-z]+)*$/', $where) ? explode('|', $where)[0] : '1';
            }, $route->uri());
            $section = self::section($path);
            if (!$section) {
                continue;
            }
            if ($route->getName() === 'orders.act') {
                // One route for all order steps; recording a payment is its own permission
                $routes[] = [$route, 'order_payments', 'edit', ['action' => 'record'] + $route->wheres];
                $routes[] = [$route, 'orders', 'edit', ['action' => '(?!record$)[a-z]+'] + $route->wheres];
                continue;
            }
            $routes[] = [$route, $section, self::level($route->uri(), $route->getActionMethod()), $route->wheres];
        }

        return $routes;
    }
}
