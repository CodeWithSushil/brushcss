<?php

declare(strict_types=1);

namespace BrushCSS\Utility;

final class UtilityCompiler
{
    /** @param array<string, true> $classes
     *  @param array<string, mixed> $options
     */
    public function compile(array $classes, array $options = []): string
    {
        $rules = [];
        $prefix = (string) ($options['prefix'] ?? '');
        $important = !empty($options['important']) ? ' !important' : '';
        foreach (array_keys($classes) as $candidate) {
            $class = $candidate;
            $variant = null;
            if (str_contains($class, ':')) {
                [$variant, $class] = explode(':', $class, 2);
            }
            if ($prefix !== '' && !str_starts_with($class, $prefix)) {
                continue;
            }
            if ($prefix !== '') {
                $class = substr($class, strlen($prefix));
            }
            $declarations = $this->declarations($class);
            if ($declarations === []) {
                continue;
            }
            $selector = '.' . $this->escape($candidate);
            if ($variant === 'hover') {
                $selector .= ':hover';
            } elseif ($variant === 'focus') {
                $selector .= ':focus';
            } elseif ($variant === 'active') {
                $selector .= ':active';
            } elseif ($variant === 'disabled') {
                $selector .= ':disabled';
            } elseif ($variant !== null) {
                continue;
            }
            $body = [];
            foreach ($declarations as $property => $value) {
                $body[] = $property . ':' . $value . $important;
            }
            $rules[] = $selector . '{' . implode(';', $body) . '}';
        }
        return implode("\n", $rules);
    }

    /** @return array<string,string> */
    private function declarations(string $class): array
    {
        $simple = [
            'block' => ['display' => 'block'],'inline-block' => ['display' => 'inline-block'],
            'inline' => ['display' => 'inline'],'flex' => ['display' => 'flex'],
            'inline-flex' => ['display' => 'inline-flex'],'grid' => ['display' => 'grid'],
            'hidden' => ['display' => 'none'],'relative' => ['position' => 'relative'],
            'absolute' => ['position' => 'absolute'],'fixed' => ['position' => 'fixed'],
            'sticky' => ['position' => 'sticky'],'flex-col' => ['flex-direction' => 'column'],
            'flex-row' => ['flex-direction' => 'row'],'flex-wrap' => ['flex-wrap' => 'wrap'],
            'items-center' => ['align-items' => 'center'],'items-start' => ['align-items' => 'flex-start'],
            'items-end' => ['align-items' => 'flex-end'],'justify-center' => ['justify-content' => 'center'],
            'justify-between' => ['justify-content' => 'space-between'],'justify-end' => ['justify-content' => 'flex-end'],
            'text-left' => ['text-align' => 'left'],'text-center' => ['text-align' => 'center'],
            'text-right' => ['text-align' => 'right'],'font-bold' => ['font-weight' => '700'],
            'font-semibold' => ['font-weight' => '600'],'font-medium' => ['font-weight' => '500'],
            'font-normal' => ['font-weight' => '400'],'w-full' => ['width' => '100%'],
            'h-full' => ['height' => '100%'],'h-screen' => ['height' => '100vh'],
            'rounded' => ['border-radius' => '0.25rem'],'rounded-md' => ['border-radius' => '0.375rem'],
            'rounded-lg' => ['border-radius' => '0.5rem'],'rounded-full' => ['border-radius' => '9999px'],
            'shadow' => ['box-shadow' => '0 1px 3px rgb(0 0 0 / .1)'],
            'shadow-md' => ['box-shadow' => '0 4px 6px -1px rgb(0 0 0 / .1)'],
            'opacity-50' => ['opacity' => '0.5'],'opacity-100' => ['opacity' => '1'],
            'overflow-hidden' => ['overflow' => 'hidden'],'overflow-auto' => ['overflow' => 'auto'],
            'cursor-pointer' => ['cursor' => 'pointer'],'text-white' => ['color' => '#fff'],
            'text-black' => ['color' => '#000'],'bg-white' => ['background-color' => '#fff'],
            'bg-black' => ['background-color' => '#000'],
        ];
        if (isset($simple[$class])) {
            return $simple[$class];
        }

        if (preg_match('/^(p|px|py|pt|pr|pb|pl|m|mx|my|mt|mr|mb|ml)-([0-6])$/', $class, $m)) {
            $space = ['0' => '0','1' => '0.25rem','2' => '0.5rem','3' => '0.75rem','4' => '1rem','5' => '1.5rem','6' => '2rem'][$m[2]];
            $props = match ($m[1]) {
                'p' => ['padding'],'px' => ['padding-left','padding-right'],'py' => ['padding-top','padding-bottom'],
                'pt' => ['padding-top'],'pr' => ['padding-right'],'pb' => ['padding-bottom'],'pl' => ['padding-left'],
                'm' => ['margin'],'mx' => ['margin-left','margin-right'],'my' => ['margin-top','margin-bottom'],
                'mt' => ['margin-top'],'mr' => ['margin-right'],'mb' => ['margin-bottom'],'ml' => ['margin-left'],
            };
            return array_fill_keys($props, $space);
        }
        if (preg_match('/^gap-([0-6])$/', $class, $m)) {
            return ['gap' => ['0' => '0','1' => '0.25rem','2' => '0.5rem','3' => '0.75rem','4' => '1rem','5' => '1.5rem','6' => '2rem'][$m[1]]];
        }
        if (preg_match('/^text-(xs|sm|base|lg|xl|2xl)$/', $class, $m)) {
            return ['font-size' => ['xs' => '0.75rem','sm' => '0.875rem','base' => '1rem','lg' => '1.125rem','xl' => '1.25rem','2xl' => '1.5rem'][$m[1]]];
        }
        if (preg_match('/^grid-cols-([1-6])$/', $class, $m)) {
            return ['grid-template-columns' => 'repeat(' . $m[1] . ',minmax(0,1fr))'];
        }
        if (preg_match('/^bg-(red|blue|green|gray)-(500|600|700)$/', $class, $m)) {
            $palette = [
                'red' => ['500' => '#ef4444','600' => '#dc2626','700' => '#b91c1c'],
                'blue' => ['500' => '#3b82f6','600' => '#2563eb','700' => '#1d4ed8'],
                'green' => ['500' => '#22c55e','600' => '#16a34a','700' => '#15803d'],
                'gray' => ['500' => '#6b7280','600' => '#4b5563','700' => '#374151'],
            ];
            return ['background-color' => $palette[$m[1]][$m[2]]];
        }
        if (preg_match('/^text-(red|blue|green|gray)-(500|600|700)$/', $class, $m)) {
            $palette = [
                'red' => ['500' => '#ef4444','600' => '#dc2626','700' => '#b91c1c'],
                'blue' => ['500' => '#3b82f6','600' => '#2563eb','700' => '#1d4ed8'],
                'green' => ['500' => '#22c55e','600' => '#16a34a','700' => '#15803d'],
                'gray' => ['500' => '#6b7280','600' => '#4b5563','700' => '#374151'],
            ];
            return ['color' => $palette[$m[1]][$m[2]]];
        }
        return [];
    }

    private function escape(string $class): string
    {
        return preg_replace_callback('/[^a-zA-Z0-9_-]/', static fn ($m) => '\\' . $m[0], $class);
    }
}
