<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\HttpFoundation\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\FileBag;

/**
 * FileBagTest.
 *
 * @author Fabien Potencier <fabien@symfony.com>
 * @author Bulat Shakirzyanov <mallluhuct@gmail.com>
 */
class FileBagTest extends TestCase
{
    /**
     * @expectedException \InvalidArgumentException
     */
    public function testFileMustBeAnArrayOrUploadedFile()
    {
        new FileBag(array('file' => 'foo'));
    }

    public function testShouldConvertsUploadedFiles()
    {
        $tmpFile = $this->createTempFile();
        $file = new UploadedFile($tmpFile, basename($tmpFile), 'text/plain', 100, 0);

        $bag = new FileBag(array('file' => array(
            'name' => basename($tmpFile),
            'type' => 'text/plain',
            'tmp_name' => $tmpFile,
            'error' => 0,
            'size' => 100,
        )));

        $this->assertEquals($file, $bag->get('file'));
    }

    public function testShouldSetEmptyUploadedFilesToNull()
    {
        $bag = new FileBag(array('file' => array(
            'name' => '',
            'type' => '',
            'tmp_name' => '',
            'error' => UPLOAD_ERR_NO_FILE,
            'size' => 0,
        )));

        $this->assertNull($bag->get('file'));
    }

    public function testShouldRemoveEmptyUploadedFilesForMultiUpload()
    {
        $bag = new FileBag(array('files' => array(
            'name' => array(''),
            'type' => array(''),
            'tmp_name' => array(''),
            'error' => array(UPLOAD_ERR_NO_FILE),
            'size' => array(0),
        )));

        $this->assertSame(array(), $bag->get('files'));
    }

    public function testShouldNotRemoveEmptyUploadedFilesForAssociativeArray()
    {
        $bag = new FileBag(array('files' => array(
            'name' => array('file1' => ''),
            'type' => array('file1' => ''),
            'tmp_name' => array('file1' => ''),
            'error' => array('file1' => UPLOAD_ERR_NO_FILE),
            'size' => array('file1' => 0),
        )));

        $this->assertSame(array('file1' => null), $bag->get('files'));
    }

    public function testShouldConvertUploadedFilesWithPhpBug()
    {
        $tmpFile = $this->createTempFile();
        $file = new UploadedFile($tmpFile, basename($tmpFile), 'text/plain', 100, 0);

        $bag = new FileBag(array(
            'child' => array(
                'name' => array(
                    'file' => basename($tmpFile),
                ),
                'type' => array(
                    'file' => 'text/plain',
                ),
                'tmp_name' => array(
                    'file' => $tmpFile,
                ),
                'error' => array(
                    'file' => 0,
                ),
                'size' => array(
                    'file' => 100,
                ),
            ),
        ));

        $files = $bag->all();
        $this->assertEquals($file, $files['child']['file']);
    }

    public function testShouldConvertNestedUploadedFilesWithPhpBug()
    {
        $tmpFile = $this->createTempFile();
        $file = new UploadedFile($tmpFile, basename($tmpFile), 'text/plain', 100, 0);

        $bag = new FileBag(array(
            'child' => array(
                'name' => array(
                    'sub' => array('file' => basename($tmpFile)),
                ),
                'type' => array(
                    'sub' => array('file' => 'text/plain'),
                ),
                'tmp_name' => array(
                    'sub' => array('file' => $tmpFile),
                ),
                'error' => array(
                    'sub' => array('file' => 0),
                ),
                'size' => array(
                    'sub' => array('file' => 100),
                ),
            ),
        ));

        $files = $bag->all();
        $this->assertEquals($file, $files['child']['sub']['file']);
    }

    public function testShouldNotConvertNestedUploadedFiles()
    {
        $tmpFile = $this->createTempFile();
        $file = new UploadedFile($tmpFile, basename($tmpFile), 'text/plain', 100, 0);
        $bag = new FileBag(array('image' => array('file' => $file)));

        $files = $bag->all();
        $this->assertEquals($file, $files['image']['file']);
    }

    /**
     * @dataProvider provideIncompletePhpFileEntries
     */
    public function testShouldIgnoreIncompletePhpFileEntries($clientKey, array $missingKeys)
    {
        $tmpFile = $this->createTempFile();
        $parallel = array('name' => '', 'type' => '', 'tmp_name' => '', 'error' => '', 'size' => '', 'zzz' => '');
        $entry = array(
            'name' => $parallel,
            'type' => $parallel,
            'tmp_name' => $parallel,
            'error' => $parallel,
            'size' => array_map('intval', $parallel),
        );
        // the values that PHP takes from the client, like file names, form a file record of their own
        $entry[$clientKey] = array('name' => 'a.txt', 'type' => 'text/plain', 'tmp_name' => $tmpFile, 'error' => '0', 'size' => '1');

        foreach ($missingKeys as $key) {
            unset($entry[$key]);
        }

        $bag = new FileBag(array('photos' => $entry));

        $this->assertNull($bag->get('photos'));
    }

    public function provideIncompletePhpFileEntries()
    {
        return array(
            'content types' => array('type', array('name', 'error')),
            'client names' => array('name', array('error')),
            'no tmp_name' => array('type', array('name', 'error', 'tmp_name')),
        );
    }

    public function testShouldConvertCompletePhpFileEntriesWithChildrenNamedLikeFileKeys()
    {
        $tmpFile = $this->createTempFile();
        $bag = new FileBag(array('photos' => array(
            'name' => array('name' => 'a.txt'),
            'type' => array('name' => 'text/plain'),
            'tmp_name' => array('name' => $tmpFile),
            'error' => array('name' => 0),
            'size' => array('name' => 1),
        )));

        $photos = $bag->get('photos');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\File\UploadedFile', $photos['name']);
    }

    public function testShouldKeepUploadedFilesUnderChildrenNamedLikeFileKeys()
    {
        $file = new UploadedFile($this->createTempFile(), 'a.txt', 'text/plain', null, null, true);
        $bag = new FileBag(array('photos' => array('name' => $file)));

        $this->assertSame(array('name' => $file), $bag->get('photos'));
    }

    protected function createTempFile()
    {
        return tempnam(sys_get_temp_dir().'/form_test', 'FormTest');
    }

    protected function setUp()
    {
        mkdir(sys_get_temp_dir().'/form_test', 0777, true);
    }

    protected function tearDown()
    {
        foreach (glob(sys_get_temp_dir().'/form_test/*') as $file) {
            unlink($file);
        }

        rmdir(sys_get_temp_dir().'/form_test');
    }
}
