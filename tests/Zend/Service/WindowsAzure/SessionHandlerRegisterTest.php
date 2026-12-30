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
 * @package    Zend_Service_WindowsAzure
 * @subpackage UnitTests
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 */

/**
 * Session handler tests that need no storage account
 *
 * @category   Zend
 * @package    Zend_Service_WindowsAzure
 * @subpackage UnitTests
 * @group      Zend_Service_WindowsAzure
 */
class Zend_Service_WindowsAzure_SessionHandlerRegisterTest extends PHPUnit_Framework_TestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testRegister()
    {
        $sessionHandler = new Zend_Service_WindowsAzure_SessionHandler(new Zend_Service_WindowsAzure_Storage_Table());
        $this->assertTrue($sessionHandler->register());
    }

    public static function provideStorages()
    {
        // class, method that returns the stored record, whether the record is an object
        return array(
            array('Zend_Service_WindowsAzure_Storage_Table', 'retrieveEntityById', true),
            array('Zend_Service_WindowsAzure_Storage_Blob', 'getBlobData', false),
        );
    }

    /**
     * @dataProvider provideStorages
     */
    public function testReadDoesNotCreateObjects($class, $method, $isEntity)
    {
        $planted = new Zend_Service_WindowsAzure_SessionHandlerRegisterTest_Planted();
        $records = array();
        foreach (array('foo|s:3:"bar";', $planted) as $value) {
            $data      = base64_encode(serialize($value));
            $records[] = $this->returnValue($isEntity ? (object) array('serializedData' => $data) : $data);
        }
        $storage = $this->getMock($class, array($method));
        $storage->expects($this->exactly(2))->method($method)
            ->will(call_user_func_array(array($this, 'onConsecutiveCalls'), $records));
        $sessionHandler = new Zend_Service_WindowsAzure_SessionHandler($storage);

        $this->assertSame('foo|s:3:"bar";', $sessionHandler->read('id'));
        Zend_Service_WindowsAzure_SessionHandlerRegisterTest_Planted::$created = 0;
        $sessionHandler->read('id');
        $this->assertSame(0, Zend_Service_WindowsAzure_SessionHandlerRegisterTest_Planted::$created);
    }
}

/**
 * Planted into stored data, must never be created from it
 */
class Zend_Service_WindowsAzure_SessionHandlerRegisterTest_Planted
{
    public static $created = 0;

    public function __wakeup()
    {
        self::$created++;
    }
}
