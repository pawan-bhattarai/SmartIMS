
/* SmartIMS Login JavaScript */

// Get show password checkbox
const showPassword = document.getElementById("showPassword");

// Get password input field
const password = document.getElementById("password");

// Check if checkbox exists
if (showPassword) {

    // Add checkbox change event
    showPassword.addEventListener("change", function () {

        // Show password
        if (this.checked) {

            password.type = "text";

        }

        // Hide password
        else {

            password.type = "password";

        }

    });

}
