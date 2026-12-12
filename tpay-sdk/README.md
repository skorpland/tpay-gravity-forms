 
### Prerequisites
- A minimum of PHP 7.3 upto 8.1


## Installation

The files inside contains all integration codes.

##Note:
This PHP library follows the following practices:

- Namespaced under `Tpay\Api`
- API throws exceptions instead of returning errors
- Options are passed as an array instead of multiple arguments wherever possible
- All requests and responses are communicated over JSON

## Documentation

Documentation of Tpay's API and their usage is available at <https://21t.cc>

## Basic Usage

Instantiate the tpay php instance with `key_id`(merchant_key) & `key_secret`(merchant_secret). 
You can obtain the keys from Account Settings of your TPay account : https://21t.cc/payment-gateway/apis/apikey


This is v2 of API still in beta. Some methods may need to be implemented yet.

```php
use Tpay\Api\Api;

$api = new Api($api_key, $api_secret);
```

The resources can be accessed via the `$api` object. All the methods invocations follows the following pattern

```php
    // $api->class->function() to access the API
    //Example
    $api->order->create($order_params); // returns invoice details for payment
    $api->payment->fetch($paymentId);   //validates paymentid is valid or not
  

  