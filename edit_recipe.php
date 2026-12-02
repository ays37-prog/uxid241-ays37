<?php
declare(strict_types=1);
session_start();




// only logged in admins can access this page
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

require __DIR__ . '/db.php';


// AI-assisted code: safely retrieve one recipe by its ID.
// with precautions for an invalid or missing ID.

// GET THE RECIPE ID FROM THE URL
$recipe_id = (int) ($_GET['id'] ?? 0);

if ($recipe_id < 1) {
  exit('Invalid recipe.');
}


// AI-assisted code: retrieve the complete recipe using a prepared statement.
$result = mysqli_execute_query(
  $conn,
  'SELECT * FROM recipes WHERE id = ?',
  [$recipe_id]
);

$recipe = mysqli_fetch_assoc($result);

// stop this that recipe does not exist
if (!$recipe) {
  exit('Recipe not found.');
}


// retrieve existing instructions
$instructions_result = mysqli_execute_query(
  $conn,
  'SELECT id, step_number, instruction, image
   FROM instructions
   WHERE recipe_id = ?
   ORDER BY step_number',
  [$recipe_id]
);

$existing_instructions = [];

foreach (mysqli_fetch_all($instructions_result, MYSQLI_ASSOC) as $step) {
  $existing_instructions[(int) $step['step_number']] = $step;
}


// AI-assisted: validate optional replacement images.
// the original image remains unchanged if no file is selected.
function save_edit_image(array $image): string {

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
    throw new RuntimeException('Only JPG, PNG, and WebP images are allowed.');
  }

  $folder = __DIR__ . '/uploads';

  // Generate a random filename rather than trusting the original.
  $filename = bin2hex(random_bytes(16)) . '.' . $allowed_types[$mime];
  $target = $folder . '/' . $filename;

  if (!move_uploaded_file($image['tmp_name'], $target)) {
    throw new RuntimeException('Could not save image.');
  }

  return 'uploads/' . $filename;
}


$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // COLLECT ALL RECIPE FIELDS
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $subtitle = trim($_POST['subtitle'] ?? '');
  $tools = trim($_POST['tools'] ?? '');
  $tips = trim($_POST['tips'] ?? '');

  $servings = filter_var($_POST['servings'] ?? '', FILTER_VALIDATE_INT);
  $category_id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);

  $prep_input = trim((string) ($_POST['prep_time'] ?? ''));
  $prep_time = $prep_input === ''
    ? null
    : filter_var($prep_input, FILTER_VALIDATE_INT);

  $ingredients = [];

  for ($i = 1; $i <= 10; $i++) {
    $ingredients[$i] = trim($_POST['ingredient_' . $i] ?? '');
  }

  $instructions = [];

  for ($i = 1; $i <= 10; $i++) {
    $instructions[$i] = trim($_POST['instruction_' . $i] ?? '');
  }


  // SERVER-SIDE VALIDATION
  if ($title === '' || mb_strlen($title) > 120) {
    $errors[] = 'Title is required and must be 120 characters or fewer.';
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

  if ($prep_time === false || ($prep_time !== null && $prep_time < 0)) {
    $errors[] = 'Preparation time must be a non-negative whole number.';
  }

  if ($category_id === false || $category_id < 1) {
    $errors[] = 'Choose a valid category.';
  } else {
    $category_result = mysqli_execute_query(
      $conn,
      'SELECT id FROM categories WHERE id = ?',
      [$category_id]
    );

    if (!mysqli_fetch_assoc($category_result)) {
      $errors[] = 'Choose a valid category.';
    }
  }

  foreach ($ingredients as $ingredient) {
    if (mb_strlen($ingredient) > 255) {
      $errors[] = 'Ingredients must be 255 characters or fewer.';
      break;
    }
  }

  // VALIDATE UPLOAD STATUS AND STEP TEXT
  $image_fields = ['recipe_image', 'ingredients_image'];

  for ($i = 1; $i <= 10; $i++) {
    $image_fields[] = 'step_image_' . $i;
  }

  foreach ($image_fields as $field) {
    $file = $_FILES[$field] ?? null;

    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
      continue;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
      $errors[] = 'Upload failed for ' . $field . '.';
    }

    if (
      str_starts_with($field, 'step_image_') &&
      $instructions[(int) substr($field, 11)] === ''
    ) {
      $errors[] = 'An instruction image needs instruction text.';
    }
  }


  // ONLY SAVE WHEN ALL INPUTS ARE VALID
  if (empty($errors)) {

    $new_files = [];
    $transaction_started = false;

    try {
      mysqli_begin_transaction($conn);
      $transaction_started = true;

      // KEEP OLD IMAGE PATHS UNLESS REPLACED
      $main_image = $recipe['main_image'];
      $ingredients_image = $recipe['ingredients_image'];

      if (
        isset($_FILES['recipe_image']) &&
        $_FILES['recipe_image']['error'] === UPLOAD_ERR_OK
      ) {
        $main_image = save_edit_image($_FILES['recipe_image']);
        $new_files[] = $main_image;
      }

      if (
        isset($_FILES['ingredients_image']) &&
        $_FILES['ingredients_image']['error'] === UPLOAD_ERR_OK
      ) {
        $ingredients_image = save_edit_image($_FILES['ingredients_image']);
        $new_files[] = $ingredients_image;
      }

      // UPDATE THE EXISTING RECIPE
      $sql = 'UPDATE recipes SET
        title = ?, description = ?, servings = ?,
        category_id = ?, subtitle = ?, prep_time = ?,
        main_image = ?, ingredients_image = ?,
        tools = ?, tips = ?,
        ingredient_1 = ?, ingredient_2 = ?,
        ingredient_3 = ?, ingredient_4 = ?,
        ingredient_5 = ?, ingredient_6 = ?,
        ingredient_7 = ?, ingredient_8 = ?,
        ingredient_9 = ?, ingredient_10 = ?
        WHERE id = ?';

      $values = [
        $title, $description, $servings, $category_id,
        $subtitle, $prep_time, $main_image, $ingredients_image,
        $tools, $tips
      ];

      for ($i = 1; $i <= 10; $i++) {
        $values[] = $ingredients[$i] === '' ? null : $ingredients[$i];
      }

      $values[] = $recipe_id;

      mysqli_execute_query($conn, $sql, $values);


      // UPDATE EXISTING STEPS OR ADD NEW STEPS
      for ($i = 1; $i <= 10; $i++) {

        $instruction = $instructions[$i];
        $old_step = $existing_instructions[$i] ?? null;
        $step_image_path = $old_step['image'] ?? null;

        if (
          isset($_FILES['step_image_' . $i]) &&
          $_FILES['step_image_' . $i]['error'] === UPLOAD_ERR_OK
        ) {
          $step_image_path = save_edit_image($_FILES['step_image_' . $i]);
          $new_files[] = $step_image_path;
        }

        if ($old_step) {
          if ($instruction === '') {
            mysqli_execute_query(
              $conn,
              'DELETE FROM instructions WHERE id = ? AND recipe_id = ?',
              [(int) $old_step['id'], $recipe_id]
            );
          } else {
            mysqli_execute_query(
              $conn,
              'UPDATE instructions SET instruction = ?, image = ?
               WHERE id = ? AND recipe_id = ?',
              [$instruction, $step_image_path, (int) $old_step['id'], $recipe_id]
            );
          }
        } elseif ($instruction !== '') {
          mysqli_execute_query(
            $conn,
            'INSERT INTO instructions
             (recipe_id, step_number, instruction, image)
             VALUES (?, ?, ?, ?)',
            [$recipe_id, $i, $instruction, $step_image_path]
          );
        }
      }

      mysqli_commit($conn);
      $transaction_started = false;

      header('Location: admin.php');
      exit;

    } catch (Throwable $error) {

      if ($transaction_started) {
        mysqli_rollback($conn);
      }

      // REMOVE NEW FILES IF SAVING FAILED
      foreach ($new_files as $file) {
        $path = __DIR__ . '/' . $file;

        if (is_file($path)) {
          unlink($path);
        }
      }

      error_log('Edit recipe failed: ' . $error->getMessage());
      $errors[] = 'Could not save recipe changes.';
    }
  }
}

// ESCAPE VALUES WHEN DISPLAYING THEM
function edit_escape(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// KEEP SUBMITTED VALUES VISIBLE IF VALIDATION FAILS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors)) {
  foreach (['title', 'description', 'subtitle', 'tools', 'tips'] as $field) {
    $recipe[$field] = trim($_POST[$field] ?? '');
  }

  $recipe['servings'] = $_POST['servings'] ?? '';
  $recipe['category_id'] = $_POST['category_id'] ?? '';
  $recipe['prep_time'] = $_POST['prep_time'] ?? '';

  for ($i = 1; $i <= 10; $i++) {
    $recipe['ingredient_' . $i] = $ingredients[$i];
    $existing_instructions[$i]['instruction'] = $instructions[$i];
  }
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Recipe | UXID 241 Cookbook</title>
  <link rel="stylesheet" href="style.css?v=10">
</head>


<body>
<a href="admin.php" class="round-button">← Back to Admin</a>



    <main class="login-page">
    <h1>Edit Recipe</h1>




<!-- AI-assisted: apply the same edit form from create recipe.php to editing a recipe, 
 using same form conventions from createrecipe.php-->

<?php if (!empty($errors)) : ?>
  <div class="login-error">
    <?php foreach ($errors as $error) : ?>
      <p><?= edit_escape($error); ?></p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form
  action="edit_recipe.php?id=<?= (int) $recipe_id; ?>"
  method="POST"
  enctype="multipart/form-data">

  <label for="title"><h2>Recipe Title</h2></label>
  <input class="form-input" type="text" id="title"
    name="title" maxlength="120"
    value="<?= edit_escape((string) $recipe['title']); ?>" required>


  <label for="recipe_image"><h2>Main Recipe Image</h2></label>
  <?php if (!empty($recipe['main_image'])) : ?>
    <img src="<?= edit_escape($recipe['main_image']); ?>"
      alt="Current recipe image"
      style="width:200px;max-width:100%;border-radius:12px;margin-bottom:30px;">
  <?php endif; ?>

  <input class="form-input" type="file"
    id="recipe_image" name="recipe_image"
    accept=".jpg,.jpeg,.png,.webp">


  <label for="subtitle"><h2>Subtitle</h2></label>
  <input class="form-input" type="text"
    id="subtitle" name="subtitle" maxlength="255"
    value="<?= edit_escape((string) ($recipe['subtitle'] ?? '')); ?>">


  <label for="prep_time"><h2>Preparation Time (Minutes)</h2></label>
  <input class="form-input" type="number"
    id="prep_time" name="prep_time" min="0"
    value="<?= edit_escape((string) ($recipe['prep_time'] ?? '')); ?>">


  <label for="description"><h2>Description</h2></label>
  <textarea class="form-input" id="description"
    name="description" required><?= edit_escape((string) ($recipe['description'] ?? '')); ?></textarea>


  <label for="servings"><h2>Servings</h2></label>
  <input class="form-input" type="number"
    id="servings" name="servings" min="1"
    value="<?= edit_escape((string) $recipe['servings']); ?>" required>


  <label for="category_id"><h2>Category</h2></label>
  <select class="form-input" id="category_id"
    name="category_id" required>
    <?php
    $categories = [
      1 => 'Chicken',
      2 => 'Beef',
      3 => 'Vegetarian',
      4 => 'Fish & Seafood',
      5 => 'Pork',
      6 => 'Turkey'
    ];
    ?>
    <?php foreach ($categories as $id => $name) : ?>
      <option value="<?= $id; ?>"
        <?= (int) $recipe['category_id'] === $id ? 'selected' : ''; ?>>
        <?= edit_escape($name); ?>
      </option>
    <?php endforeach; ?>
  </select>


  <h2>Ingredients</h2>

  <?php for ($i = 1; $i <= 10; $i++) : ?>
    <label for="ingredient_<?= $i; ?>">
      Ingredient <?= $i; ?>
    </label>
    <input class="form-input" type="text"
      id="ingredient_<?= $i; ?>"
      name="ingredient_<?= $i; ?>"
      maxlength="255"
      value="<?= edit_escape((string) ($recipe['ingredient_' . $i] ?? '')); ?>">
  <?php endfor; ?>


  <label for="ingredients_image"><h2>Ingredients Image</h2></label>
  <?php if (!empty($recipe['ingredients_image'])) : ?>
    <img src="<?= edit_escape($recipe['ingredients_image']); ?>"
      alt="Current ingredients image"
      style="width:200px;max-width:100%;border-radius:12px;">
  <?php endif; ?>
  <input class="form-input" type="file"
    id="ingredients_image" name="ingredients_image"
    accept=".jpg,.jpeg,.png,.webp">


  <label for="tools"><h2>Tools</h2></label>
  <textarea class="form-input" id="tools"
    name="tools" rows="4"><?= edit_escape((string) ($recipe['tools'] ?? '')); ?></textarea>


  <label for="tips"><h2>Tips</h2></label>
  <textarea class="form-input" id="tips"
    name="tips" rows="4"><?= edit_escape((string) ($recipe['tips'] ?? '')); ?></textarea>


  <h2>Recipe Instructions</h2>

  <?php for ($i = 1; $i <= 10; $i++) : ?>
    <label for="instruction_<?= $i; ?>">
      <h2>Step <?= $i; ?></h2>
    </label>

    <textarea class="form-input"
      id="instruction_<?= $i; ?>"
      name="instruction_<?= $i; ?>"
      rows="4"><?= edit_escape((string) ($existing_instructions[$i]['instruction'] ?? '')); ?></textarea>

    <label for="step_image_<?= $i; ?>">
      Step <?= $i; ?> Image (Optional)
    </label>

    <?php if (!empty($existing_instructions[$i]['image'])) : ?>
      <img
        src="<?= edit_escape($existing_instructions[$i]['image']); ?>"
        alt="Current Step <?= $i; ?> image"
        style="width:200px;max-width:100%;border-radius:12px;">
    <?php endif; ?>

    <input class="form-input" type="file"
      id="step_image_<?= $i; ?>"
      name="step_image_<?= $i; ?>"
      accept=".jpg,.jpeg,.png,.webp">
  <?php endfor; ?>

  <br>
  <button type="submit" class="dark-button">Save Changes</button>
</form>


  </main>

</body>
</html>