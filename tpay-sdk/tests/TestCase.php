<?php

namespace Tpay\Tests;

use Tpay\Api\Api;
use Tpay\Api\Request;
use PHPUnit\Framework\TestCase as PhpUnitTest;

class TestCase extends PhpUnitTest
{
    
    public function setUp(): void
    {
        $apiKey = "";
        $apiSecret = "";
        
        $this->api = new Api( $apiKey, $apiSecret);
    }
}