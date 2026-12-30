<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One timeline entry. Entries are only ever added, never edited.
 */
class OrderEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'files' => 'array', 'created_at' => 'datetime'];

    /**
     * An Edit Order entry as a list, or null for any other entry:
     * ['rows' => [['title' => product or field, 'changes' => [[what, old, new], ...], 'text' => ...], ...], 'total' => [old, new] or null].
     * Entries from before the changes were kept as a list are read from their text.
     */
    public function editList()
    {
        if ($this->type !== 'edited' || !preg_match('/^Order edited\. (.*?)(?:\s*Order total AED ([\d,.]*\d) to AED ([\d,.]*\d)\.)?$/su', (string) $this->message, $m)) {
            return null;
        }
        $changes = $this->data['changes'] ?? null;
        if (!is_array($changes)) {
            // Each change ends in a figure and a full stop, so a full stop inside a product name doesn't split it
            preg_match_all('/\S.*?(?:to [\d,.]*\d%?|at AED [\d,.]*\d|% discount|pcs\))\.(?=\s|$)/su', $m[1], $found);
            $changes = implode(' ', $found[0]) === trim($m[1]) ? $found[0] : [trim($m[1])];
        }

        $rows = [];
        foreach (array_filter($changes) as $change) {
            if (is_array($change)) {
                $rows[] = ['title' => $change[0], 'changes' => [['', $change[1], $change[2]]], 'text' => null];
            } elseif (preg_match('/^(?:(.+): )?((?:quantity|unit price|discount|Delivery) .+)\.$/su', $change, $c)) {
                $parts = [];
                foreach (preg_split('/, (?=quantity|unit price|discount)/', $c[2]) as $part) {
                    $parts[] = preg_match('/^(quantity|unit price|discount|Delivery) (.+) to (.+)$/su', $part, $p)
                        ? [$c[1] === '' ? '' : ucfirst($p[1]), $p[2], $p[3]] : [$part, '', ''];
                }
                $rows[] = ['title' => $c[1] === '' ? 'Delivery' : $c[1], 'changes' => $parts, 'text' => null];
            } elseif (preg_match('/^(Added|Removed) (.+?)(?:, (\d+ pcs at .+)| \((\d+ pcs)\))\.$/su', $change, $c)) {
                $rows[] = ['title' => $c[2], 'changes' => [], 'text' => $c[1] . ' · ' . (($c[3] ?? '') ?: $c[4])];
            } else {
                $rows[] = ['title' => '', 'changes' => [], 'text' => $change];
            }
        }

        return ['rows' => $rows, 'total' => isset($m[3]) ? [$m[2], $m[3]] : null];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
