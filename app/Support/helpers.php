<?php

declare(strict_types=1);

if (! function_exists('lroute')) {
    /**
     * route() dans la langue courante : en anglais, la route « en.* » (préfixe /en) si elle existe.
     *
     * @param  array<string, mixed>|mixed  $parameters
     */
    function lroute(string $name, mixed $parameters = [], bool $absolute = true, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale !== 'fr' && app('router')->has($locale.'.'.$name)) {
            return route($locale.'.'.$name, $parameters, $absolute);
        }

        return route($name, $parameters, $absolute);
    }
}

if (! function_exists('switch_locale_url')) {
    /** Même page dans l'autre langue. */
    function switch_locale_url(string $locale): string
    {
        $route = request()->route();
        $name = $route?->getName();
        if ($name === null) {
            return $locale === 'fr' ? url('/') : url('/'.$locale);
        }
        $base = preg_replace('/^en\./', '', $name) ?? $name;
        $params = $route->parameters();

        try {
            $url = lroute($base, $params, true, $locale);
        } catch (Throwable) {
            return $locale === 'fr' ? url('/') : url('/'.$locale);
        }
        $query = request()->getQueryString();

        return $query && $base !== 'home' ? $url.'?'.$query : $url;
    }
}
