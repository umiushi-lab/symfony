<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\HttpKernel\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\UriSigner;

class UriSignerTest extends TestCase
{
    public function testSign()
    {
        $signer = new UriSigner('foobar');

        $this->assertContains('?_hash=', $signer->sign('http://example.com/foo'));
        $this->assertContains('&_hash=', $signer->sign('http://example.com/foo?foo=bar'));
    }

    public function testCheck()
    {
        $signer = new UriSigner('foobar');

        $this->assertFalse($signer->check('http://example.com/foo?_hash=foo'));
        $this->assertFalse($signer->check('http://example.com/foo?foo=bar&_hash=foo'));
        $this->assertFalse($signer->check('http://example.com/foo?foo=bar&_hash=foo&bar=foo'));

        $this->assertTrue($signer->check($signer->sign('http://example.com/foo')));
        $this->assertTrue($signer->check($signer->sign('http://example.com/foo?foo=bar')));
        $this->assertTrue($signer->check($signer->sign('http://example.com/foo?foo=bar&0=integer')));

        $this->assertSame($signer->sign('http://example.com/foo?foo=bar&bar=foo'), $signer->sign('http://example.com/foo?bar=foo&foo=bar'));
    }

    public function testCheckWithDifferentArgSeparator()
    {
        $this->iniSet('arg_separator.output', '&amp;');
        $signer = new UriSigner('foobar');

        $this->assertSame(
            'http://example.com/foo?baz=bay&foo=bar&_hash=rIOcC%2FF3DoEGo%2FvnESjSp7uU9zA9S%2F%2BOLhxgMexoPUM%3D',
            $signer->sign('http://example.com/foo?foo=bar&baz=bay')
        );
        $this->assertTrue($signer->check($signer->sign('http://example.com/foo?foo=bar&baz=bay')));
    }

    /**
     * @dataProvider provideControlCharacters
     */
    public function testCheckRejectsAControlCharacterInAParameterName($byte)
    {
        $signer = new UriSigner('foobar');
        $signed = $signer->sign('http://example.com/foo?user_id=1');
        preg_match('/[?&]_hash=([^&]+)/', $signed, $m);

        // parse_url() reads "user\x01id" as "user_id", PHP does not when it fills $_GET: "user_id=2"
        // is the only "user_id" PHP sees, while parse_url() collapses the pair and the signed "1" wins
        $queryString = 'user_id=2&user'.$byte.'id=1&_hash='.$m[1];
        parse_str($queryString, $query);

        $this->assertSame('2', $query['user_id']);
        $this->assertFalse($signer->check('http://example.com/foo?'.$queryString));
    }

    public function provideControlCharacters()
    {
        return array(array("\x01"), array("\x09"), array("\x1F"), array("\x7F"));
    }

    public function testCheckRejectsAControlCharacterInThePath()
    {
        $signer = new UriSigner('foobar');
        $signed = $signer->sign('http://example.com/files/a_b');

        $this->assertTrue($signer->check($signed));
        $this->assertFalse($signer->check(str_replace('a_b', "a\x01b", $signed)));
    }

    public function testCheckRejectsAParameterNameAlias()
    {
        $signer = new UriSigner('foobar');
        $signed = $signer->sign('http://example.com/unsubscribe?user_id=1');

        // "user.id", "user id" and "user[id" all read back as "user_id" when PHP fills $_GET
        foreach (array('user.id=2', 'user%20id=2', 'user+id=2', 'user%5Bid=2', 'user%2Eid=2') as $alias) {
            $this->assertFalse($signer->check($signed.'&'.$alias), $alias);
        }

        // an alias placed on the hash parameter is refused too
        $this->assertFalse($signer->check(str_replace('_hash=', '.hash=x&_hash=', $signed)));

        // a genuine signed URI still verifies
        $this->assertTrue($signer->check($signed));
    }

    /**
     * @dataProvider provideUnsignedPairs
     */
    public function testCheckRejectsAPairThatIsNotSigned($pair)
    {
        $signer = new UriSigner('foobar');
        $signed = $signer->sign('http://example.com/foo?foo=bar&ids[]=1');

        $this->assertTrue($signer->check($signed));
        $this->assertFalse($signer->check(str_replace('?', '?'.$pair.'&', $signed)));
    }

    public function provideUnsignedPairs()
    {
        return array(
            // PHP ignores these pairs
            'value without name' => array('=x'),
            'name that starts with a bracket' => array('[x]=1'),
            'space' => array('+'),
            'encoded space' => array('%20'),
            'name after a NUL byte' => array('%00x=1'),
            // PHP lets the signed pair replace these ones
            'duplicated key' => array('foo=baz'),
            'duplicated hash' => array('_hash=x'),
            'duplicated key of an array' => array('ids=2'),
        );
    }

    /**
     * @dataProvider provideIgnoredPairs
     */
    public function testCheckRejectsPairsPastMaxInputVars($pair)
    {
        $signer = new UriSigner('foobar');
        $signed = $signer->sign('http://example.com/foo?foo=bar');

        // PHP stops reading after max_input_vars pairs, the ones it ignores included
        $uri = $signed.str_repeat('&'.$pair, (int) ini_get('max_input_vars')).'&admin=1';

        $this->assertFalse(@$signer->check($uri));
    }

    public function provideIgnoredPairs()
    {
        return array(
            'value without name' => array('=x'),
            'name that starts with a bracket' => array('[x]=1'),
        );
    }
}
