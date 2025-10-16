<?php

namespace Refine;

class RefineCli
{
    public function list_($args, $assoc_args): void
    {
        unset($args);

        $format = $assoc_args['format'] ?? 'table';
        $schema = Refine::getOptionSchema();
        $state  = Refine::loadSettings();
        $items  = [];

        foreach ($schema as $key => $meta) {
            $items[] = [
                'option'      => $key,
                'label'       => $meta['label'],
                'enabled'     => !empty($state[$key]) ? 1 : 0,
                'default'     => !empty($meta['default']) ? 1 : 0,
                'description' => $meta['description'],
            ];
        }

        \WP_CLI\Utils\format_items($format, $items, ['option', 'label', 'enabled', 'default', 'description']);
    }

    public function interactive($args, $assoc_args): void
    {
        unset($args);

        $format = strtolower($assoc_args['format'] ?? 'table');

        if (!empty($assoc_args['config'])) {
            $config = Refine::getInteractiveConfiguration();
            if ($format === 'json') {
                \WP_CLI::print_value($config, ['format' => 'json']);
            } else {
                $rows = array_map(function ($item) {
                    return [
                        'key'   => $item['key'],
                        'label' => $item['label'],
                    ];
                }, $config['schema']);
                \WP_CLI\Utils\format_items('table', $rows, ['key', 'label']);
            }

            return;
        }

        $page    = isset($assoc_args['page']) ? (int) $assoc_args['page'] : 1;
        $perPage = isset($assoc_args['per-page']) ? (int) $assoc_args['per-page'] :
            (isset($assoc_args['per_page']) ? (int) $assoc_args['per_page'] : Refine::INTERACTIVE_PAGE_SIZE);
        $toggle  = $assoc_args['toggle'] ?? null;

        if ($toggle !== null && !array_key_exists($toggle, Refine::getOptionSchema())) {
            \WP_CLI::error(sprintf('Unknown option "%s".', $toggle));
        }

        if ($toggle !== null) {
            if (array_key_exists('value', $assoc_args)) {
                $target = $this->toBoolean($assoc_args['value']);
            } elseif (array_key_exists('enable', $assoc_args)) {
                $target = true;
            } elseif (array_key_exists('disable', $assoc_args)) {
                $target = false;
            } else {
                $settings = Refine::loadSettings();
                $target   = empty($settings[$toggle]);
            }

            $payload = Refine::toggleInteractiveOption($toggle, $target, $page, $perPage);

            if (isset($payload['error'])) {
                \WP_CLI::error($payload['error']);
            }
        } else {
            $payload = Refine::getInteractiveList($page, $perPage);
        }

        if ($format === 'json') {
            \WP_CLI::print_value($payload, ['format' => 'json']);
            return;
        }

        $items = $payload['items'] ?? [];

        if (empty($items)) {
            \WP_CLI::log('No items to display.');
        } else {
            $rows = array_map(function ($item) {
                return [
                    'key'    => $item['key'],
                    'label'  => $item['label'],
                    'status' => !empty($item['checked']) ? 'on' : 'off',
                ];
            }, $items);

            \WP_CLI\Utils\format_items('table', $rows, ['key', 'label', 'status']);
            \WP_CLI::log(sprintf('Page %d of %d (%d total items)', $payload['page'], $payload['total_pages'], $payload['total_items']));
        }

        if (!empty($payload['message'])) {
            \WP_CLI::success($payload['message']);
        }
    }

    public function schema($args, $assoc_args): void
    {
        unset($args);

        $format = $assoc_args['format'] ?? 'table';
        $schema = Refine::getOptionSchema();
        $items  = [];

        foreach ($schema as $key => $meta) {
            $items[] = [
                'option'      => $key,
                'label'       => $meta['label'],
                'default'     => !empty($meta['default']) ? 1 : 0,
                'description' => $meta['description'],
            ];
        }

        \WP_CLI\Utils\format_items($format, $items, ['option', 'label', 'default', 'description']);
    }

    public function set($args, $assoc_args): void
    {
        if (empty($args[0])) {
            \WP_CLI::error('Missing option key.');
        }

        if (!array_key_exists($args[0], Refine::getOptionSchema())) {
            \WP_CLI::error(sprintf('Unknown option "%s".', $args[0]));
        }

        if (!array_key_exists('value', $assoc_args)) {
            \WP_CLI::error('Please supply --value=true|false.');
        }

        $value    = $this->toBoolean($assoc_args['value']);
        $settings = Refine::loadSettings();
        $settings[$args[0]] = $value;

        Refine::saveSettings($settings);

        \WP_CLI::success(sprintf('Option "%s" set to %s.', $args[0], $value ? 'enabled' : 'disabled'));
    }

    public function enable($args, $assoc_args): void
    {
        unset($assoc_args);
        $this->updateToggle($args, true);
    }

    public function disable($args, $assoc_args): void
    {
        unset($assoc_args);
        $this->updateToggle($args, false);
    }

    public function reset($args, $assoc_args): void
    {
        unset($args, $assoc_args);

        Refine::saveSettings([], false);
        \WP_CLI::success('Refine options reset to defaults.');
    }

    private function updateToggle(array $args, bool $value): void
    {
        if (empty($args[0])) {
            \WP_CLI::error('Missing option key.');
        }

        if (!array_key_exists($args[0], Refine::getOptionSchema())) {
            \WP_CLI::error(sprintf('Unknown option "%s".', $args[0]));
        }

        $settings           = Refine::loadSettings();
        $settings[$args[0]] = $value;
        Refine::saveSettings($settings);

        \WP_CLI::success(sprintf('Option "%s" %s.', $args[0], $value ? 'enabled' : 'disabled'));
    }

    private function toBoolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($filtered === null) {
            \WP_CLI::error(sprintf('Unable to interpret "%s" as a boolean value.', (string) $value));
        }

        return $filtered;
    }
}
