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
 * @package    Zend_Tool
 * @subpackage UnitTests
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 */

/**
 * @category   Zend
 * @package    Zend_Tool
 * @subpackage UnitTests
 * @copyright  Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license    http://framework.zend.com/license/new-bsd     New BSD License
 *
 * @group Zend_Tool
 * @group Zend_Tool_Framework
 */
class Zend_Tool_Framework_System_Provider_ManifestTest extends PHPUnit_Framework_TestCase
{
    public function testShowListsMetadataAttributesAndArrayValue()
    {
        $registry = new Zend_Tool_Framework_Registry();
        $registry->getManifestRepository()->addMetadata(new Zend_Tool_Framework_Metadata_Tool(array(
            'name'       => 'foo',
            'clientName' => 'console',
            'value'      => array('a' => 1, 'b' => 2),
        )));

        $provider = new Zend_Tool_Framework_System_Provider_Manifest();
        $provider->setRegistry($registry);
        $provider->show();

        $this->assertSame(
            'Tool'
            . '   foo'
            . '      ' . str_pad('type=Tool, clientName=console', 50) . ' : a=1, b=2',
            $registry->getResponse()->getContent()
        );
    }
}
