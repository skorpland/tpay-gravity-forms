function invokeTPAY() {
    var data = tpay_script_vars.data;

    var setDisabled = function(id, state) {
        if (typeof state === 'undefined') {
            state = true;
        }

        var elem = document.getElementById(id);

        if (state === false) {
            elem.removeAttribute('disabled');
        } else {
            elem.setAttribute('disabled', state);
        }
    };

    // Payment was closed without handler getting called
    data.modal = {
        ondismiss: function() {
            setDisabled('btn-tpay', false);
            document.getElementById('tpayform').action = '';
            document.tpayform.submit();
        }
    };

    data.handler = function(payment) {
        setDisabled('btn-tpay-cancel');

        var successMsg = document.getElementById('msg-tpay-success');

        successMsg.style.display = 'block';

        document.getElementById('tpay_payment_id').value =
            payment.tpay_payment_id;

        document.getElementById('tpay_signature').value =
            payment.tpay_signature;

        document.tpayform.submit();
    };

    var tpayCheckout = new Tpay(data);

    // global method
    function openCheckout() {
        // Disable the pay button
        setDisabled('btn-tpay');

        tpayCheckout.open();
    }

    function addEvent(element, evnt, funct) {
        if (element.attachEvent) {
            return element.attachEvent('on' + evnt, funct);
        } else {
            return element.addEventListener(evnt, funct, false);
        }
    }

    // Attach event listener
    addEvent(document.getElementById('btn-tpay'), 'click', openCheckout);

    setTimeout(openCheckout);
}

invokeTPAY();
