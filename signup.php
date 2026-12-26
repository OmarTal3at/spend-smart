<?php // Loads database connection and handles new account registration
require_once 'db.php'; // Connects to MySQL and loads helper functions
redirectIfLoggedIn($pdo); // Sends already signed-in users to Dashboard

$username = ''; // Keeps typed username if sign-up fails
$email = ''; // Keeps typed email if sign-up fails
$error = ''; // Holds validation error message

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Runs when the user submits the sign-up form
  $username = strtolower(trim($_POST['username'] ?? '')); // Cleans username to lowercase
  $email = strtolower(trim($_POST['email'] ?? '')); // Cleans email to lowercase
  $password = $_POST['password'] ?? ''; // Reads password input

  if (strlen($username) < 3 || preg_match('/\s/', $username)) { // Validates username length and no spaces
    $error = 'Username must be at least 3 characters with no spaces.'; // Sets username error
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // Validates email format
    $error = 'Please enter a valid email address.'; // Sets email error
  } elseif (strlen($password) < 6) { // Validates minimum password length
    $error = 'Password must be at least 6 characters.'; // Sets password error
  } else { // Checks whether username or email is already taken
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1'); // Prepares duplicate check
    $check->execute([$username, $email]); // Runs duplicate check safely
    if ($check->fetch()) { // Found an existing account with same username or email
      $error = 'That username or email is already taken. Please choose another.'; // Sets duplicate error
    } else { // Creates the new account with a hashed password
      $hash = password_hash($password, PASSWORD_DEFAULT); // Hashes password securely using PHP built-in hashing
      $insert = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)'); // Prepares user insert query
      $insert->execute([$username, $email, $hash]); // Saves user with default 50/30/20 rule

      session_regenerate_id(true); // Creates a fresh session ID for security
      $_SESSION['user_id'] = (int) $pdo->lastInsertId(); // Logs the new user in immediately
      $_SESSION['username'] = $username; // Saves username in session
      header('Location: index.php'); // Redirects straight to Dashboard
      exit; // Stops script after redirect
    } // Ends duplicate check branch
  } // Ends input validation branch
} // Ends POST handler

$pageTitle = 'Sign Up'; // Browser tab title for this page
$showNav = false; // Hides the navbar on the sign-up page
require 'header.php'; // Outputs HTML head and opening body tag
/* Ends Sign Up PHP logic */ ?>

  <main class="auth-wrap"> <!-- Centers the sign-up card on the screen -->
    <section class="auth-card" aria-label="Sign up"> <!-- Card containing the registration form -->
      <h1 class="auth-brand"> <!-- Main page heading showing logo and brand name -->
        <img src="logo.svg" alt="Spend Smart logo" class="brand-logo" width="22" height="22"> <!-- App logo image with descriptive alt text -->
        <span>Spend Smart</span> <!-- Displays the app brand name -->
      </h1> <!-- Ends the brand heading -->
      <p class="auth-sub">Create your account to save your budget in the database.</p> <!-- Short helper line below the brand -->

      <form id="signupForm" method="post" action="signup.php"> <!-- Sign-up form collecting username, email, and password -->
        <label for="username">Username</label> <!-- Label connected to the username input -->
        <input id="username" name="username" type="text" value="<?php echo e($username); ?>" placeholder="e.g. ahmed2026" autocomplete="username" required> <!-- Text field for a unique username -->

        <label for="email">Email</label> <!-- Label connected to the email input -->
        <input id="email" name="email" type="email" value="<?php echo e($email); ?>" placeholder="e.g. ahmed@example.com" autocomplete="email" required> <!-- Email field checked by the browser -->

        <label for="password">Password</label> <!-- Label connected to the password input -->
        <input id="password" name="password" type="password" placeholder="At least 6 characters" autocomplete="new-password" required> <!-- Hidden text field for the new password -->

        <button type="submit" id="submitBtn">Create account</button> <!-- Submit button to register the account -->
        <div class="msg<?php echo $error !== '' ? ' err' : ''; ?>" id="msg" role="alert"><?php echo e($error); ?></div> <!-- Box displaying sign-up error messages -->
      </form> <!-- Ends the sign-up form -->

      <p class="auth-switch"> <!-- Helper prompt for existing users -->
        Already have an account? <a href="login.php">Sign in</a> <!-- Link back to the sign-in page -->
      </p> <!-- Ends the switch prompt -->
    </section> <!-- Ends the sign-up card -->
  </main> <!-- Ends the centered main area -->

<?php require 'footer.php'; /* Loads shared footer, script, and closing tags */ ?>
