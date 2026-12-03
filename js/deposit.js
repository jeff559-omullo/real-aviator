function depositMpesa() {

    let amount = document.getElementById('amount').value;
    let phone = document.getElementById('phone').value;

    if (amount == "") {
        alert("Enter amount");
        return;
    }

    if (phone == "") {
        alert("Enter phone number");
        return;
    }

    fetch('/depositNow', {

        method: 'POST',

        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },

        body: JSON.stringify({
            amount: amount,
            phone: phone
        })

    })

    .then(response => response.json())

    .then(data => {

        if (data.success) {

            document.getElementById("depositMessage").innerHTML =
                "<div class='alert alert-success'>" +
                data.message +
                "<br>Please complete the payment on your phone." +
                "</div>";

        } else {

            document.getElementById("depositMessage").innerHTML =
                "<div class='alert alert-danger'>" +
                data.message +
                "</div>";

        }

    })

    .catch(error => {

        console.log(error);

    });

}