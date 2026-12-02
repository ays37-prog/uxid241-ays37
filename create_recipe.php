<?php
declare(strict_types=1);
session_start();


if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

require __DIR__ . '/db.php';
// kick out non users from this page



// AI assisted code: 
// help me with creating a safe and unique filename for the user's uploaded image.
function make_safe_name(
  string $original_name,
  string $extension,
  string $folder
): string {
// turn whatever filename user uploaded into a clean, safe, unique one


  $base = pathinfo($original_name, PATHINFO_FILENAME);
  // removes the original extension


  $base = strtolower($base);
  // all lowercase


  $base = preg_replace('/[^a-z0-9]+/', '-', $base);
  // anything that isn't a-z or 0-9 is replaced by -
  // so: my-delicious-pasta-


  $base = trim($base, '-');
  // removes extra - from the beginning and end, not between words


  $base = substr($base, 0, 60);
  // file name maximum character count is 60


  if ($base === '') {
    $base = 'upload';
  }
  // if !!!.jpg becomes empty, give it the name upload.jpg


  $safe_name = $base . '.' . $extension;
  // combines safe trimmed base with verified MIME extension


  $counter = 1;


  // is there already a file with this name inside my uploads folder?
  while (file_exists($folder . '/' . $safe_name)) {

    $safe_name = $base . '-' . $counter . '.' . $extension;

    $counter++;
  }


  return $safe_name;
}


// AI assisted code:
// validate and save recipe images securely and in a 
// way that is reusable for main image, ingredients image, 
// and instruction images.

function save_recipe_image(array $image): string {
  if ($image['error'] !== UPLOAD_ERR_OK) {
    throw new RuntimeException('Image upload failed.');
  }

  if ($image['size'] > 2 * 1024 * 1024) {
    throw new RuntimeException('Image must be 2 MB or smaller.');
  }

  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($image['tmp_name']);

  $allowed_types = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
  ];

  if (!isset($allowed_types[$mime])) {
    throw new RuntimeException(
      'Only JPG, PNG, and WebP images are allowed.'
    );
  }

  $upload_folder = __DIR__ . '/uploads';

  // get extension from verified mime type
  $extension = $allowed_types[$mime];
  // create unique filename
  $safe_name = make_safe_name(
    $image['name'],
    $extension,
    $upload_folder
  );


  // create final locaiion
  $target = $upload_folder . '/' . $safe_name;

  // move img from temporary stoarage location to uploads
  if (!move_uploaded_file($image['tmp_name'], $target)) {
    throw new RuntimeException('Could not save the image.');
  }

  // return to store in mySQL
  return 'uploads/' . $safe_name;
}





// AI-assisted code:
// PROMPT: using a prepared statement, set up this form so 
// that it correctly validates the user input and adds a 
// new recipe properly from the given form fields. 
$errors = [];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // COLLECT RECIPE INFORMATION
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $subtitle = trim($_POST['subtitle'] ?? '');
  $prep_time = trim($_POST['prep_time'] ?? '');
  $tools = trim($_POST['tools'] ?? '');
  $tips = trim($_POST['tips'] ?? '');

  $servings_input = trim((string) ($_POST['servings'] ?? ''));
  $category_input = trim((string) ($_POST['category_id'] ?? ''));

  $servings = filter_var($servings_input, FILTER_VALIDATE_INT);
  $category_id = filter_var($category_input, FILTER_VALIDATE_INT);

  // COLLECT ALL 10 INGREDIENTS
  $ingredients = [];

  for ($i = 1; $i <= 10; $i++) {
    $ingredients[$i] = trim($_POST['ingredient_' . $i] ?? '');
  }

  // COLLECT ALL 10 INSTRUCTION STEPS
  $instructions = [];

  for ($i = 1; $i <= 10; $i++) {
    $instruction = trim($_POST['instruction_' . $i] ?? '');

    if ($instruction !== '') {
      $instructions[$i] = $instruction;
    }
  }


  // VALIDATE REGULAR RECIPE INFORMATION
  if ($title === '' || mb_strlen($title) > 120) {
    $errors[] = 'Recipe title is required and must be 120 characters or fewer.';
  }

  if ($description === '') {
    $errors[] = 'Description is required.';
  }

  if (mb_strlen($subtitle) > 255) {
    $errors[] = 'Subtitle must be 255 characters or fewer.';
  }

  if ($servings === false || $servings < 1 || $servings > 1000) {
    $errors[] = 'Servings must be between 1 and 1000.';
  }

  // CHECK CATEGORY AGAINST THE ACTUAL DATABASE
  if ($category_id === false || $category_id < 1) {
    $errors[] = 'Please choose a valid category.';
  } else {
    $category_result = mysqli_execute_query(
      $conn,
      'SELECT id FROM categories WHERE id = ?',
      [$category_id]
    );

    if (!mysqli_fetch_assoc($category_result)) {
      $errors[] = 'Please choose a valid category.';
    }
  }
  

  // PREPARATION TIME IS OPTIONAL
  $prep_time_value = null;

  if ($prep_time !== '') {
    $checked_time = filter_var($prep_time, FILTER_VALIDATE_INT);

    if ($checked_time === false || $checked_time < 0) {
      $errors[] = 'Preparation time must be a non-negative whole number.';
    } else {
      $prep_time_value = $checked_time;
    }
  }

  // VALIDATE INGREDIENT LENGTHS
  foreach ($ingredients as $ingredient) {
    if (mb_strlen($ingredient) > 255) {
      $errors[] = 'Each ingredient must be 255 characters or fewer.';
      break;
    }
  }


  // CHECK MAIN RECIPE IMAGE
  $image = $_FILES['recipe_image'] ?? null;

  if (!$image || $image['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'Please upload a recipe image.';
  }

  // OPTIONAL INGREDIENTS IMAGE
  $ingredients_image = $_FILES['ingredients_image'] ?? null;

  if (
    $ingredients_image &&
    !in_array(
      $ingredients_image['error'],
      [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE],
      true
    )
  ) {
    $errors[] = 'Ingredients image upload failed.';
  }

  // CHECK OPTIONAL INSTRUCTION IMAGES
  for ($i = 1; $i <= 10; $i++) {
    $step_image = $_FILES['step_image_' . $i] ?? null;

    if (!$step_image || $step_image['error'] === UPLOAD_ERR_NO_FILE) {
      continue;
    }

    if ($step_image['error'] !== UPLOAD_ERR_OK) {
      $errors[] = 'Step ' . $i . ' image upload failed.';
    }

    // DO NOT SAVE AN IMAGE WITHOUT INSTRUCTION TEXT
    if (!isset($instructions[$i])) {
      $errors[] = 'Step ' . $i . ' needs instruction text if an image is selected.';
    }
  }


  // AI-assisted code:
  // Save recipe fields and instruction rows using prepared
  // statements and a database transaction.
  // Reuse the existing validated image-upload function.

  if (empty($errors)) {

    $saved_files = [];
    $transaction_started = false;

    try {

      // START DATABASE TRANSACTION
      mysqli_begin_transaction($conn);
      $transaction_started = true;

      // SAVE MAIN IMAGE
      $image_path = save_recipe_image($image);
      $saved_files[] = $image_path;

      // SAVE OPTIONAL INGREDIENTS IMAGE
      $ingredients_image_path = null;

      if (
        $ingredients_image &&
        $ingredients_image['error'] === UPLOAD_ERR_OK
      ) {
        $ingredients_image_path = save_recipe_image($ingredients_image);
        $saved_files[] = $ingredients_image_path;
      }

      // PREPARE INGREDIENT VALUES FOR DATABASE
      $ingredient_values = [];

      for ($i = 1; $i <= 10; $i++) {
        $ingredient_values[] = $ingredients[$i] === ''
          ? null
          : $ingredients[$i];
      }

      // INSERT COMPLETE RECIPE
      $recipe_sql = 'INSERT INTO recipes (
        title,
        description,
        servings,
        category_id,
        subtitle,
        prep_time,
        main_image,
        ingredients_image,
        tools,
        tips,
        ingredient_1,
        ingredient_2,
        ingredient_3,
        ingredient_4,
        ingredient_5,
        ingredient_6,
        ingredient_7,
        ingredient_8,
        ingredient_9,
        ingredient_10
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
      )';

      $recipe_values = array_merge(
        [
          $title,
          $description,
          $servings,
          $category_id,
          $subtitle,
          $prep_time_value,
          $image_path,
          $ingredients_image_path,
          $tools,
          $tips
        ],
        $ingredient_values
      );

      mysqli_execute_query($conn, $recipe_sql, $recipe_values);

      // GET THE ID OF THE RECIPE WE JUST CREATED
      $recipe_id = mysqli_insert_id($conn);


      // INSERT EACH COMPLETED INSTRUCTION
      foreach ($instructions as $step_number => $instruction) {

        $step_image_path = null;
        $step_image = $_FILES['step_image_' . $step_number] ?? null;

        // SAVE OPTIONAL STEP IMAGE
        if (
          $step_image &&
          $step_image['error'] === UPLOAD_ERR_OK
        ) {
          $step_image_path = save_recipe_image($step_image);
          $saved_files[] = $step_image_path;
        }

        // PREPARED STATEMENT FOR INSTRUCTION ROW
        mysqli_execute_query(
          $conn,
          'INSERT INTO instructions
            (recipe_id, step_number, instruction, image)
           VALUES (?, ?, ?, ?)',
          [
            $recipe_id,
            $step_number,
            $instruction,
            $step_image_path
          ]
        );
      }

      // ALL DATABASE WRITES SUCCEEDED
      mysqli_commit($conn);
      $transaction_started = false;

      header('Location: admin.php');
      exit;

    } catch (Throwable $error) {

      // UNDO DATABASE CHANGES IF SOMETHING FAILED
      if ($transaction_started) {
        mysqli_rollback($conn);
      }

      // REMOVE NEWLY SAVED IMAGES FROM FAILED ATTEMPT
      foreach ($saved_files as $saved_file) {
        $file_location = __DIR__ . '/' . $saved_file;

        if (is_file($file_location)) {
          unlink($file_location);
        }
      }

// AI-assisted: temporary local debugging
error_log('Recipe creation failed: ' . $error->getMessage());

$errors[] = 'Could not save the recipe. Please try again.';

// TEMPORARY DEBUGGING - LOCAL MAMP ONLY
if (in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true)) {
  $errors[] = 'DEBUG: ' . $error->getMessage();
}
    }
  }
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add A Recipe | UXID 241 Cookbook</title>
  <link rel="stylesheet" href="style.css?v=10">
</head>


<body>

  <a href="admin.php" class="round-button">← Back to Admin</a>


  <main class="login-page">
    <h1>Add a Recipe</h1>
    
<!-- AI Assisted code -->
<!-- prompt: provide the sufficient cod ethat will enable users to 
 create a new recipe by filling in forms that account for title, 
 image, subtitle, etc in all my php admin fields -->

<?php if (!empty($errors)) : ?>
  <div class="login-error">
    <?php foreach ($errors as $error) : ?>
      <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form
    action="create_recipe.php"
    method="POST"
    enctype="multipart/form-data">
    

    <label for="title"><h2>Recipe Title</h2></label>
    <input
        class="form-input"
        type="text"
        id="title"
        name="title"
        required>


    <label for="recipe_image"><h2>Recipe Image</h2></label>
    <input
        class="form-input"
        type="file"
        id="recipe_image"
        name="recipe_image"
        accept=".jpg,.jpeg,.png,.webp"
        required>

    <label for="subtitle"><h2>Recipe Subtitle</h2></label>
    <input
      class="form-input"
      type="text"
      id="subtitle"
      name="subtitle"
      maxlength="255">


    <label for="prep_time"><h2>Preparation Time (Minutes)</h2></label>
    <input
      class="form-input"
      type="number"
      id="prep_time"
      name="prep_time"
      min="0">


      <label for="description"><h2>Description</h2></label>
      <textarea
        class="form-input"
        id="description"
        name="description"
        required></textarea>


      <label for="servings"><h2>Servings</h2></label>
      <input
        class="form-input"
        type="number"
        id="servings"
        name="servings"
        min="1"
        required>


      <label for="category_id"><h2>Category</h2></label>
      <select
        class="form-input"
        id="category_id"
        name="category_id"
        required>


        <option value="">Choose a category</option>
        <option value="1">Chicken</option>
        <option value="2">Beef</option>
        <option value="3">Vegetarian</option>
        <option value="4">Fish & Seafood</option>
        <option value="5">Pork</option>
        <option value="6">Turkey</option>
      </select>


    <h2>Ingredients</h2>
    <?php for ($i = 1; $i <= 10; $i++) : ?>
      <label for="ingredient_<?= $i; ?>">Ingredient <?= $i; ?></label>
      <input
        class="form-input"
        type="text"
        id="ingredient_<?= $i; ?>"
        name="ingredient_<?= $i; ?>"
        maxlength="255">
    <?php endfor; ?>


      <label for="tools"><h2>Tools</h2></label>
      <textarea
        class="form-input"
        id="tools"
        name="tools"
        rows="4"></textarea>


      <label for="tips"><h2>Tips</h2></label>
      <textarea
        class="form-input"
        id="tips"
        name="tips"
        rows="4"></textarea>



  <!-- AI-ASSISTED CODE: 
   prompt: can you assist in allowing users to 
   add their subsequent image and ingredients 
   into the form for submission? so every ingradient also gets an image upload,
   but runs through the sanitization protocol -->

<h2>Recipe Instructions</h2>

<?php for ($i = 1; $i <= 10; $i++) : ?>
  <label for="instruction_<?= $i; ?>">
    <h2>Step <?= $i; ?></h2>
  </label>

  <textarea
    class="form-input"
    id="instruction_<?= $i; ?>"
    name="instruction_<?= $i; ?>"
    rows="4"></textarea>


  <label for="step_image_<?= $i; ?>">
    Step <?= $i; ?> Image (Optional)
  </label>

  <input
    class="form-input"
    type="file"
    id="step_image_<?= $i; ?>"
    name="step_image_<?= $i; ?>"
    accept=".jpg,.jpeg,.png,.webp">
<?php endfor; ?>


<!-- optional ingredients image -->
<label for="ingredients_image"><h2>Ingredients Image</h2></label>
<input
  class="form-input"
  type="file"
  id="ingredients_image"
  name="ingredients_image"
  accept=".jpg,.jpeg,.png,.webp">

      <br>
      <button type="submit" class="dark-button">Add Recipe</button>

    </form>

  </main>

</body>
</html>











