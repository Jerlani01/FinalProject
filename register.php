<?php
session_start();
include 'connect.php';

// Stores the error in the session and sends the user back to the login page
// The $form parameter tells Index.php which tab (sign in or sign up) to show
function back_with_error($msg, $form = 'signIn') {
    $_SESSION['auth_error'] = $msg;
    $_SESSION['auth_form']  = $form;
    header("Location: Index.php");
    exit();
}

// Handle sign up
if (isset($_POST['signUp'])) {
    $firstName = trim($_POST['fName'] ?? '');
    $lastName  = trim($_POST['lName'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    // Keep the typed values so the form doesn't reset if there's a validation error
    $_SESSION['auth_old'] = ['fName' => $firstName, 'lName' => $lastName, 'email' => $email];

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
        back_with_error("All fields are required.", 'signUp');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        back_with_error("Invalid email address.", 'signUp');
    }
    if (strlen($password) < 6) {
        back_with_error("Password must be at least 6 characters.", 'signUp');
    }

    // Make sure this email isn't already registered
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        back_with_error("An account with this email already exists.", 'signUp');
    }
    $stmt->close();

    // Hash the password with bcrypt before saving
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "INSERT INTO users (firstName, lastName, email, password) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("ssss", $firstName, $lastName, $email, $hashed);

    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;
        $stmt->close();

        unset($_SESSION['auth_old']);

        // Automatically log the user in after registering so they don't have to sign in again
        $_SESSION['user_id']   = $new_id;
        $_SESSION['email']     = $email;
        $_SESSION['firstName'] = $firstName;

        header("Location: Dashboard2.php");
        exit();
    } else {
        back_with_error("Registration error. Please try again.", 'signUp');
    }
}

// Handle sign in
if (isset($_POST['signIn'])) {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Keep the email filled so the user doesn't have to retype it if login fails
    $_SESSION['auth_old'] = ['email' => $email];

    if ($email === '' || $password === '') {
        back_with_error("Please enter both email and password.", 'signIn');
    }

    $stmt = $conn->prepare("SELECT id, firstName, email, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // password_verify handles the bcrypt comparison securely
        if (password_verify($password, $row['password'])) {
            unset($_SESSION['auth_old']);

            $_SESSION['user_id']   = (int)$row['id'];
            $_SESSION['email']     = $row['email'];
            $_SESSION['firstName'] = $row['firstName'];

            header("Location: Dashboard2.php");
            exit();
        }
    }

    back_with_error("Incorrect email or password. Try again.", 'signIn');
}

// Redirect anyone who hits this URL directly without submitting a form
header("Location: Index.php");
exit();
?>