<?php
/**
 * Zend Framework
 *
 * LICENSE
 *
 * This source file is subject to the new BSD license that is bundled
 * with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://framework.zend.com/license/new-bsd
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@zend.com so we can send you a copy immediately.
 *
 * @category   Zend
 * @package    Zend_Cache
 * @subpackage UnitTests
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 * @version    $Id$
 */

/**
 * Zend_Cache
 */
// require_once 'Zend/Cache.php';


// require_once 'Zend/Cache/Backend/File.php';
class Zend_Cache_Backend_FooBarTest extends Zend_Cache_Backend_File { }
class FooBarTestBackend extends Zend_Cache_Backend_File { }

// require_once 'Zend/Cache/Core.php';
class Zend_Cache_Frontend_FooBarTest extends Zend_Cache_Core { }
class FooBarTestFrontend extends Zend_Cache_Core { }

/**
 * @category   Zend
 * @package    Zend_Cache
 * @subpackage UnitTests
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 * @group      Zend_Cache
 */
class Zend_Cache_FactoryTest extends PHPUnit_Framework_TestCase
{

    public function setUp()
    {
    }

    public function tearDown()
    {
    }

    public function testFactoryCorrectCall()
    {
        $generated_frontend = Zend_Cache::factory('Core', 'File');
        $this->assertEquals('Zend_Cache_Core', get_class($generated_frontend));
    }

    public function testFactoryCorrectCallWithCustomBackend()
    {
        $generated_frontend = Zend_Cache::factory('Core', 'FooBarTest', array(), array(), false, false, true);
        $this->assertEquals('Zend_Cache_Core', get_class($generated_frontend));
    }

    public function testFactoryCorrectCallWithCustomBackend2()
    {
        $generated_frontend = Zend_Cache::factory('Core', 'FooBarTestBackend', array(), array(), false, true, true);
        $this->assertEquals('Zend_Cache_Core', get_class($generated_frontend));
    }

    public function testFactoryCorrectCallWithCustomFrontend()
    {
        $generated_frontend = Zend_Cache::factory('FooBarTest', 'File', array(), array(), false, false, true);
        $this->assertEquals('Zend_Cache_Frontend_FooBarTest', get_class($generated_frontend));
    }

    public function testFactoryCorrectCallWithCustomFrontend2()
    {
        $generated_frontend = Zend_Cache::factory('FooBarTestFrontend', 'File', array(), array(), true, false, true);
        $this->assertEquals('FooBarTestFrontend', get_class($generated_frontend));
    }
    public function testFactoryLoadsPlatformBackend()
    {
        try {
            $cache = Zend_Cache::factory('Core', 'Zend-Platform');
        } catch (Zend_Cache_Exception $e) {
            $message = $e->getMessage();
            if (strstr($message, 'Incorrect backend')) {
                $this->fail('Zend Platform is a valid backend');
            }
        }
    }

    public function testBadFrontend()
    {
        try {
            Zend_Cache::factory('badFrontend', 'File', array(), array(), false, false, false);
        } catch (Zend_Exception $e) {
            return;
        }
        $this->fail('Zend_Exception was expected but not thrown');
    }

    public function testBadBackend()
    {
        try {
            Zend_Cache::factory('Output', 'badBackend', array(), array(), false, false, false);
        } catch (Zend_Exception $e) {
            return;
        }
        $this->fail('Zend_Exception was expected but not thrown');
    }
    
    /**
     * @group ZF-11988
     */
    public function testNamespacedFrontendClassAccepted()
    {
        try {
            Zend_Cache::factory('ZF11988\Frontend', 'File', array(), array(), true, false, false);
            $this->fail('Zend_Cache_Exception was expected but not thrown');
        } catch ( Zend_Cache_Exception $e ) {
            $this->assertNotEquals('Invalid frontend name [ZF11988\Frontend]', $e->getMessage());
        }
    }
    
    /**
     * @group ZF-11988
     */
    public function testNamespacedBackendClassAccepted()
    {
        try {
            Zend_Cache::factory('Output', 'ZF11988\Backend', array(), array(), false, true, false);
            $this->fail('Zend_Cache_Exception was expected but not thrown');
        } catch ( Zend_Cache_Exception $e ) {
            $this->assertNotEquals('Invalid backend name [ZF11988\Backend]', $e->getMessage());
        }
    }

    public static function provideFrontendsWithSerialization()
    {
        return array(
            array('Zend_Cache_Core', array()),
            array('Zend_Cache_Frontend_File', array('master_files' => array(__FILE__))),
            array('Zend_Cache_Frontend_Output', array()),
        );
    }

    /**
     * @dataProvider provideFrontendsWithSerialization
     */
    public function testLoadWithoutObjects($class, $options)
    {
        $value   = array('a', new stdClass());
        $backend = $this->getMock('Zend_Cache_Backend_Test', array('load', 'test'));
        $backend->expects($this->any())->method('test')->will($this->returnValue(time() + 60));
        $backend->expects($this->any())->method('load')
            ->will($this->returnCallback(function ($id) use ($value) {
                return $id === 'id' ? serialize($value) : false;
            }));
        $cache = new $class($options + array('automatic_serialization' => true));
        $cache->setBackend($backend);

        $loaded = Zend_Cache::loadWithoutObjects($cache, 'id');
        $this->assertSame('a', $loaded[0]);
        $this->assertInstanceOf('__PHP_Incomplete_Class', $loaded[1]);
        $this->assertFalse(Zend_Cache::loadWithoutObjects($cache, 'missing'));
        $this->assertEquals($value, $cache->load('id'));

        // the value is a string for a cache without serialization
        $cache->setOption('automatic_serialization', false);
        $this->assertSame(serialize($value), Zend_Cache::loadWithoutObjects($cache, 'id'));
    }

    public function testLoadWithoutObjectsDoesNotInterfereWithOwnLoadMethod()
    {
        $cache = new Zend_Cache_FactoryTest_WrappingCache(array('automatic_serialization' => true));
        $cache->setBackend(new Zend_Cache_Backend_Test());
        $this->assertSame('foo', Zend_Cache::loadWithoutObjects($cache, 'id'));
    }
}

/**
 * Stores each value inside of an object
 */
class Zend_Cache_FactoryTest_WrappingCache extends Zend_Cache_Core
{
    public function load($id, $doNotTestCacheValidity = false, $doNotUnserialize = false)
    {
        $item = unserialize(serialize(new ArrayObject(array($this->_backend->load($id)))));
        return $doNotUnserialize ? 'raw' : $item[0];
    }
}
