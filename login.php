<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/db.php';
// LOADS EXISTING db.php 




// AI ASSISTED CODE:
// Prompt: Help me create a PHP login system that looks up a user
// with a prepared statement, verifies their password using password_verify(),
// and begins a session.

$login_error = '';
// start with no login eror

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
// did they submit the form?
// only run this code if the form was submitted
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
// post holds everything the form sent: 'email@gmail' and 'pw123'
// ?? if missing use empty text


  // PREPARED STATEMENT FINDS USER BY EMAIL IN THE DATABASE BY ID
  $statement = mysqli_prepare(
    $conn,
    'SELECT id, email, password_hash
     FROM users
     WHERE email = ?'
  );
  //find in the row of users where the email matches something ill fill in shortly
  // placeholder


  mysqli_stmt_bind_param(
    $statement,
    's',
    $email
  );
// fill in the ? with $email. s means string text


  mysqli_stmt_execute($statement);
  $result = mysqli_stmt_get_result($statement);
  $user = mysqli_fetch_assoc($result);
  // found email@email and pwhash in users table


  // VERIFY ENTERED PASSWORD AGAINST STORED HASH
  if (
    $user &&
    password_verify($password, $user['password_hash'])
  ) {
  // if a user was found AND the types password matches the stored scrambled version 


    // CREATE A NEW SESSION ID AT LOGIN
    session_regenerate_id(true);


    $_SESSION['user_id'] = (int) $user['id'];
    header('Location: admin.php');
    exit;
  }
  // send the visitor to admin.php and stop running this rile


$login_error = 'Invalid email or password';}
?>


<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Log In | UXID 241 Cookbook</title>
  <link rel="stylesheet" href="style.css?v=10">
</head>

<body>
    <a href="index.php" class="round-button">←  Back to Recipes</a>

  <main class="login-page">
    <h1>Log In</h1>



<?php if ($login_error !== '') : ?>
  <p class="login-error">
    <?= htmlspecialchars(
      $login_error,
      ENT_QUOTES,
      'UTF-8'
    ); ?>
  </p>
<?php endif; ?>
    <!-- invalid email or password message -->


    <form action="login.php" method="POST">
    <!-- send information to login.php hide request so not in URL-->
    <!-- send submitted information inside the http request rather than putting it in the URL -->

      <label for="email"><h2>Email</h2></label>
      <input
        class="form-input"
        type="email"
        id="email"
        name="email"
        required>
    <!-- do not submit the form is the field is empty -->



      <label for="password"><h2>Password</h2></label>
      <input
        class="form-input"
        type="password"
        id="password"
        name="password"
        required>

        <br>

      <button type="submit" class="dark-button">Log In Now</button>
      <!-- sends email and pw to login.php with POST -->
    </form>

    <br>
    <h2>OR</h2>
    <br>

    
<a href="register.php" class="creme-button">
  Create an Account
</a>

  </main>

</body>
</html>