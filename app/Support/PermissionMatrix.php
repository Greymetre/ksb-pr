<?php

namespace App\Support;

/**
 * Groups permission names into modules × action columns for the
 * Roles & Permissions screen, using the name's suffix:
 *   beat_create → module "Beat", column "Create"
 *   sales_summary_dashboard (no known suffix) → module "Sales Summary Dashboard", column "View"
 * A name that cannot take its column (already used in that module) is shown
 * as a labelled chip in the "Other" column.
 */
class PermissionMatrix
{
    public const COLUMNS = [
        'view'     => 'View',
        'create'   => 'Create',
        'edit'     => 'Edit',
        'show'     => 'Show',
        'delete'   => 'Delete',
        'active'   => 'Active',
        'upload'   => 'Upload',
        'download' => 'Download',
        'template' => 'Template',
    ];

    /** Name suffix → column. */
    private const SUFFIXES = [
        'access' => 'view', 'view' => 'view', 'list' => 'view',
        'create' => 'create', 'add' => 'create',
        'edit' => 'edit', 'update' => 'edit',
        'show' => 'show',
        'delete' => 'delete', 'destroy' => 'delete',
        'active' => 'active', 'status' => 'active',
        'upload' => 'upload', 'import' => 'upload',
        'download' => 'download', 'export' => 'download',
        'template' => 'template',
    ];

    /**
     * @param array<string,int> $idsByName permission name → id
     * @return array<int, array{key:string, label:string, cells:array<string,array{ids:int[],names:string[]}>, others:array<int,array{label:string,ids:int[],names:string[]}>}>
     */
    public static function build(array $idsByName): array
    {
        $modules = [];
        // Names with a real suffix first, so e.g. "beat_access" takes Beat's View before a bare "beat".
        uksort($idsByName, fn ($a, $b) => [self::split($a)[1] === null, $a] <=> [self::split($b)[1] === null, $b]);

        foreach ($idsByName as $name => $id) {
            [$prefix, $col] = self::split($name);
            $key = $prefix ?? $name;
            $col ??= 'view';

            $modules[$key] ??= ['key' => $key, 'label' => self::humanize($key), 'cells' => [], 'others' => []];

            if (!isset($modules[$key]['cells'][$col])) {
                $modules[$key]['cells'][$col] = ['ids' => [(int) $id], 'names' => [$name]];
            } else {
                $modules[$key]['others'][] = ['label' => self::humanize($name), 'ids' => [(int) $id], 'names' => [$name]];
            }
        }

        $modules = array_values($modules);
        usort($modules, fn ($a, $b) => strnatcasecmp($a['label'], $b['label']));

        return $modules;
    }

    public static function humanize(string $name): string
    {
        return ucwords(trim(preg_replace('/[_\-\s]+/', ' ', $name)));
    }

    /** @return array{0:?string,1:?string} [prefix, column] */
    private static function split(string $name): array
    {
        if (preg_match('/^(.+)[_\-](' . implode('|', array_keys(self::SUFFIXES)) . ')$/i', $name, $m)) {
            return [$m[1], self::SUFFIXES[strtolower($m[2])]];
        }

        return [null, null];
    }
}
