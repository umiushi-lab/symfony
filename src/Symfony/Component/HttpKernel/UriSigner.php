<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\HttpKernel;

use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Signs URIs.
 *
 * @author Fabien Potencier <fabien@symfony.com>
 */
class UriSigner
{
    private $secret;

    /**
     * @param string $secret A secret
     */
    public function __construct($secret)
    {
        $this->secret = $secret;
    }

    /**
     * Signs a URI.
     *
     * The given URI is signed by adding a _hash query string parameter
     * which value depends on the URI and the secret.
     *
     * @param string $uri A URI to sign
     *
     * @return string The signed URI
     */
    public function sign($uri)
    {
        $url = parse_url($uri);
        if (isset($url['query'])) {
            parse_str($url['query'], $params);
        } else {
            $params = array();
        }

        $uri = $this->buildUrl($url, $params);

        return $uri.(false === strpos($uri, '?') ? '?' : '&').'_hash='.$this->computeHash($uri);
    }

    /**
     * Checks that a URI contains the correct hash.
     *
     * @param string $uri A signed URI
     *
     * @return bool True if the URI is signed correctly, false otherwise
     */
    public function check($uri)
    {
        $url = parse_url($uri);
        if (isset($url['query'])) {
            parse_str($url['query'], $params);
        } else {
            $params = array();
        }

        if (empty($params['_hash'])) {
            return false;
        }

        // parse_url() rewrites every control character to an underscore, while PHP keeps it when it
        // fills $_GET: such a URI is not the one the application reads, and sign() never returns one.
        // Check with parse_url() because its C locale can differ from PCRE's.
        $bytes = 'x'.str_replace('#', '', count_chars($uri, 3));
        if ($bytes !== parse_url('?'.$bytes, PHP_URL_QUERY)) {
            return false;
        }

        // sign() only writes names as parse_str() returns them. A name that PHP rewrites (e.g. "user.id",
        // read as "user_id") would merge here with the signed parameter, while its value is the one the
        // application reads. This also rejects an alias of the hash parameter such as ".hash".
        if (array_keys($params) !== array_keys(HeaderUtils::parseQuery($url['query']))) {
            return false;
        }

        // sign() writes one pair per value. PHP ignores some pairs, lets a later pair replace an earlier one
        // and stops reading after max_input_vars pairs: none of those is hashed, while another reader of
        // the same query string can take them into account.
        $values = 0;
        array_walk_recursive($params, function () use (&$values) { ++$values; });
        if ($values !== count(preg_split('/['.preg_quote(ini_get('arg_separator.input'), '/').']/', $url['query'], -1, PREG_SPLIT_NO_EMPTY))) {
            return false;
        }

        $hash = urlencode($params['_hash']);
        unset($params['_hash']);

        $expected = $this->computeHash($this->buildUrl($url, $params));

        if (function_exists('hash_equals')) {
            return hash_equals($expected, $hash);
        }

        // PHP < 5.6 without symfony/polyfill-php56: constant time comparison
        if (!is_string($hash) || strlen($expected) !== strlen($hash)) {
            return false;
        }

        $result = 0;
        for ($i = 0, $len = strlen($expected); $i < $len; ++$i) {
            $result |= ord($expected[$i]) ^ ord($hash[$i]);
        }

        return 0 === $result;
    }

    private function computeHash($uri)
    {
        return urlencode(base64_encode(hash_hmac('sha256', $uri, $this->secret, true)));
    }

    private function buildUrl(array $url, array $params = array())
    {
        ksort($params, SORT_STRING);
        $url['query'] = http_build_query($params, '', '&');

        $scheme = isset($url['scheme']) ? $url['scheme'].'://' : '';
        $host = isset($url['host']) ? $url['host'] : '';
        $port = isset($url['port']) ? ':'.$url['port'] : '';
        $user = isset($url['user']) ? $url['user'] : '';
        $pass = isset($url['pass']) ? ':'.$url['pass'] : '';
        $pass = ($user || $pass) ? "$pass@" : '';
        $path = isset($url['path']) ? $url['path'] : '';
        $query = isset($url['query']) && $url['query'] ? '?'.$url['query'] : '';
        $fragment = isset($url['fragment']) ? '#'.$url['fragment'] : '';

        return $scheme.$user.$pass.$host.$port.$path.$query.$fragment;
    }
}
