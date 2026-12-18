<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\HttpFoundation;

/**
 * Reads query strings the way PHP fills $_GET.
 *
 * @internal
 */
class HeaderUtils
{
    /**
     * Parses a query string like parse_str(), but keeps the parameter names that PHP rewrites (dots, spaces, ...).
     *
     * Copied from HeaderUtils::parseQuery() of later versions (2.7 has no HeaderUtils otherwise),
     * for Request::normalizeQueryString() and UriSigner::check().
     *
     * @param string $query
     *
     * @return array
     */
    public static function parseQuery($query)
    {
        $q = array();
        $glue = $separator = '&';

        if ('&' !== $separators = ini_get('arg_separator.input')) {
            // PHP splits a query string on every character of arg_separator.input
            $glue = $separator = $separators[0];
            $query = strtr($query, $separators, str_repeat($separator, strlen($separators)));
        }

        foreach (explode($separator, $query) as $v) {
            $isEmpty = '' === $v;

            if (false !== $i = strpos($v, "\0")) {
                $v = substr($v, 0, $i);
            }

            if (false === $i = strpos($v, '=')) {
                $k = urldecode($v);
                $v = '';
            } else {
                $k = urldecode(substr($v, 0, $i));
                $v = substr($v, $i);
            }

            if (false !== $i = strpos($k, "\0")) {
                $k = substr($k, 0, $i);
            }

            $k = ltrim($k, ' ');

            if (false === $i = strpos($k, '[')) {
                // PHP counts a pair for max_input_vars even when it declares no parameter
                $q[] = '' === $k.$v && !$isEmpty ? '=' : bin2hex($k).$v;
            } else {
                $q[] = bin2hex(substr($k, 0, $i)).rawurlencode(substr($k, $i)).$v;
            }
        }

        parse_str(implode($glue, $q), $q);

        $query = array();

        foreach ($q as $k => $v) {
            if (false !== $i = strpos($k, '_')) {
                $query[substr_replace($k, pack('H*', substr($k, 0, $i)).'[', 0, 1 + $i)] = $v;
            } else {
                $query[pack('H*', $k)] = $v;
            }
        }

        return $query;
    }
}
