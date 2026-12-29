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
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 * @version    $Id$
 */

/**
 * Optional interface for save handlers that can tell which session ids exist
 *
 * It is needed for session.use_strict_mode (enabled by default as of php 8.6), which replaces unknown session ids
 * sent by a client with new ones. Save handlers without this interface accept every id. It has no effect on php < 7.3.
 *
 * @category   Zend
 * @package    Zend_Session
 * @subpackage SaveHandler
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 */
interface Zend_Session_SaveHandler_StrictModeInterface
{
    /**
     * Whether a session with this id exists, also if it has no data
     *
     * Not named validateId() like php's own method: existing save handlers may have such a method
     * for another purpose or with another signature, and php 8.6 added one to its SessionHandler class.
     *
     * @param string $id
     * @return boolean
     */
    public function isKnownSessionId($id);
}
