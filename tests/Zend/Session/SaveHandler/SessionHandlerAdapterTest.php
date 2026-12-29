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
 * @package    Zend_Session
 * @subpackage UnitTests
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 */

/**
 * @category   Zend
 * @package    Zend_Session
 * @subpackage UnitTests
 * @group      Zend_Session
 */
class Zend_Session_SaveHandler_SessionHandlerAdapterTest extends PHPUnit_Framework_TestCase
{
    public function testCallsAndReturnValuesArePassedThrough()
    {
        $handler = new Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler();
        $handler->data['abc'] = 'foo|s:3:"bar";';
        $adapter = new Zend_Session_SaveHandler_SessionHandlerAdapter($handler);

        $this->assertSame(true, $adapter->open('/save/path', 'PHPSESSID'));
        $this->assertSame('foo|s:3:"bar";', $adapter->read('abc'));
        $this->assertSame('', $adapter->read('def'));
        $this->assertSame(true, $adapter->write('def', 'baz|i:1;'));
        $this->assertSame(true, $adapter->destroy('abc'));
        $this->assertSame(0, $adapter->gc(1440));
        $this->assertSame(true, $adapter->close());

        $this->assertSame(array(
            array('open', array('/save/path', 'PHPSESSID')),
            array('read', array('abc')),
            array('read', array('def')),
            array('write', array('def', 'baz|i:1;')),
            array('destroy', array('abc')),
            array('gc', array(1440)),
            array('close', array()),
        ), $handler->calls);
        $this->assertSame(array('def' => 'baz|i:1;'), $handler->data);
    }

    public function testCreateSidUsesDefaultSessionIdGenerator()
    {
        $adapter = new Zend_Session_SaveHandler_SessionHandlerAdapter(
            new Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler()
        );

        $id = $adapter->create_sid();
        $this->assertRegExp('/^[a-zA-Z0-9,-]+$/', $id);
        $this->assertNotSame($id, $adapter->create_sid());
    }

    public function testValidateIdRejectsOnlyTheJustCreatedId()
    {
        $adapter = new Zend_Session_SaveHandler_SessionHandlerAdapter(
            new Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler()
        );

        $this->assertTrue($adapter->validateId('unknownSessionId'));

        $id = $adapter->create_sid();
        $this->assertFalse($adapter->validateId($id));
        $this->assertTrue($adapter->validateId($id));
    }

    public function testValidateIdAsksTheSaveHandlerIfItCanTell()
    {
        $handler = new Zend_Session_SaveHandler_SessionHandlerAdapterTest_StrictModeHandler();
        $handler->data['known'] = '';
        $adapter = new Zend_Session_SaveHandler_SessionHandlerAdapter($handler);
        $adapter->open('/save/path', 'PHPSESSID');

        $this->assertTrue($adapter->validateId('known'));
        $this->assertFalse($adapter->validateId('unknown'));

        // collision with an existing session
        $id = $adapter->create_sid();
        $handler->data[$id] = '';
        $this->assertTrue($adapter->validateId($id));
    }

    public function testValidateIdOfTheSaveHandlerIsNotUsed()
    {
        $adapter = new Zend_Session_SaveHandler_SessionHandlerAdapter(
            new Zend_Session_SaveHandler_SessionHandlerAdapterTest_OwnValidateId()
        );
        $adapter->open('/save/path', 'PHPSESSID');

        $this->assertTrue($adapter->validateId('unknown'));
        $this->assertFalse($adapter->validateId($adapter->create_sid()));
    }

    public function testValidateIdAcceptsCreatedIdOnceItWasRead()
    {
        $adapter = new Zend_Session_SaveHandler_SessionHandlerAdapter(
            new Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler()
        );

        $id = $adapter->create_sid();
        $adapter->read($id);
        $this->assertTrue($adapter->validateId($id));
    }

    /**
     * Same assertions on all php versions: below 7.3 Zend_Session::setSaveHandler() registers
     * the callbacks, on 7.3+ the adapter.
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testSessionIdHandlingOfRegisteredSaveHandler()
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_cookies', '0');
        Zend_Session::$_unitTestEnabled = false;
        $handler = new Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler();
        Zend_Session::setSaveHandler($handler);

        // an unknown session id is accepted in strict mode, the save handler cannot validate ids
        session_id('zf1sUnknownSessionId0123456789ab');
        $this->assertTrue(session_start());
        $this->assertSame('zf1sUnknownSessionId0123456789ab', session_id());
        $_SESSION['foo'] = 'bar';

        // new session ids are not mistaken for collisions
        $this->assertTrue(session_regenerate_id());
        $regeneratedId = session_id();
        $this->assertNotSame('zf1sUnknownSessionId0123456789ab', $regeneratedId);
        // php 7.3 and 7.4 fail here for every callback save handler, they take each new id for a collision
        if (PHP_VERSION_ID < 70300 || PHP_VERSION_ID >= 80000) {
            $this->assertInternalType('string', session_create_id());
        }
        session_write_close();
        $this->assertSame('foo|s:3:"bar";', $handler->data[$regeneratedId]);

        // the session is continued when started again
        $this->assertTrue(session_start());
        $this->assertSame($regeneratedId, session_id());
        $this->assertSame('bar', $_SESSION['foo']);
        session_write_close();
    }

    /**
     * php replaces only the callbacks it gets, validateId() of the adapter stays registered
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testReplacedSaveHandlerIsNotAskedForSessionIds()
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_cookies', '0');
        Zend_Session::$_unitTestEnabled = false;
        Zend_Session::setSaveHandler(new Zend_Session_SaveHandler_SessionHandlerAdapterTest_StrictModeHandler());
        $handler = new Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler();
        $handler->data['known'] = 'foo|s:3:"bar";';
        // passing the callbacks one by one is deprecated as of php 8.4
        @session_set_save_handler(
            array($handler, 'open'),
            array($handler, 'close'),
            array($handler, 'read'),
            array($handler, 'write'),
            array($handler, 'destroy'),
            array($handler, 'gc')
        );

        session_id('known');
        $this->assertTrue(session_start());
        $this->assertSame('known', session_id());
        $this->assertSame(array('foo' => 'bar'), $_SESSION);
        session_write_close();
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testNewSessionIdIsKeptWhenSessionIsStartedAgain()
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_cookies', '0');
        Zend_Session::$_unitTestEnabled = false;
        $handler = new Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler();
        Zend_Session::setSaveHandler($handler);

        $this->assertTrue(session_start());
        $id = session_id();
        $_SESSION['foo'] = 'bar';
        session_write_close();

        $this->assertTrue(session_start());
        $this->assertSame($id, session_id());
        $this->assertSame('bar', $_SESSION['foo']);
        session_write_close();
    }
}

/**
 * Save handler keeping the session data in memory and recording the calls
 */
class Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler implements Zend_Session_SaveHandler_Interface
{
    public $data = array();

    public $calls = array();

    public function open($save_path, $name)
    {
        $this->calls[] = array(__FUNCTION__, func_get_args());
        return true;
    }

    public function close()
    {
        $this->calls[] = array(__FUNCTION__, func_get_args());
        return true;
    }

    public function read($id)
    {
        $this->calls[] = array(__FUNCTION__, func_get_args());
        return isset($this->data[$id]) ? $this->data[$id] : '';
    }

    public function write($id, $data)
    {
        $this->calls[] = array(__FUNCTION__, func_get_args());
        $this->data[$id] = $data;
        return true;
    }

    public function destroy($id)
    {
        $this->calls[] = array(__FUNCTION__, func_get_args());
        unset($this->data[$id]);
        return true;
    }

    public function gc($maxlifetime)
    {
        $this->calls[] = array(__FUNCTION__, func_get_args());
        return 0;
    }
}

/**
 * Save handler that knows which sessions exist
 */
class Zend_Session_SaveHandler_SessionHandlerAdapterTest_StrictModeHandler
    extends Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler
    implements Zend_Session_SaveHandler_StrictModeInterface
{
    /**
     * @return int not a bool on purpose, php would take 0 for success
     */
    public function isKnownSessionId($id)
    {
        return (int) isset($this->data[$id]);
    }
}

/**
 * Save handler without Zend_Session_SaveHandler_StrictModeInterface, php 8.6 has such a method in SessionHandler
 */
class Zend_Session_SaveHandler_SessionHandlerAdapterTest_OwnValidateId
    extends Zend_Session_SaveHandler_SessionHandlerAdapterTest_ArrayHandler
{
    public function validateId($id)
    {
        return false;
    }
}
