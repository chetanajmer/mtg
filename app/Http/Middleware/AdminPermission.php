<?php

namespace App\Http\Middleware;

use App\Services\AdminAccess;
use Closure;
use Illuminate\Http\Request;

/**
 * Lets an admin open a page only when their role has the permission for it.
 * Sections and paths: config/admin_permissions.php. Rules: App\Services\AdminAccess.
 */
class AdminPermission
{
    public function handle(Request $request, Closure $next)
    {
        $adminId = session()->get('admin_id');
        if (!AdminAccess::admin($adminId)) {
            // The account was deleted while its owner was logged in
            session()->forget(['admin_email', 'admin_id', 'role', 'pcat']);

            return $request->ajax() || $request->wantsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect('admin')->with('error', 'Please login to continue');
        }

        $section = AdminAccess::section($request->path());
        $route = $request->route();
        if ($section && !AdminAccess::can($adminId, $section, AdminAccess::level($route->uri(), $route->getActionMethod()))) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => 'Your role does not have permission to do this.'], 403);
            }

            return redirect('dashboard')->with('error', 'Your role does not have permission to do this.');
        }

        return $next($request);
    }
}
