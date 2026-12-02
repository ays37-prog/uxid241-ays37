<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
$recipe_id = (int) ($_GET['id'] ?? 0);

// strict about types. load db connection
// read recipe ID from the URL to open clicked recipe



//AI assisted code: display the clicked recipe's title, decription, main img, etc
// using a prepared statement that pulls from my sql database

$sql = 'SELECT recipes.*, categories.name AS category
        FROM recipes
        INNER JOIN categories ON recipes.category_id = categories.id
        WHERE recipes.id = ?';
        // get every column from recipes table for the recipe ID that matches []


$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $recipe_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$recipe = mysqli_fetch_assoc($result);
// $recipe is one array holding clicked recipe's id, title, subtitle, descr, etc


// if recipe doesnt exist print error msg
if (!$recipe) {
  exit('Recipe not found.');
}

// get step number, text, img, from instructions table
// BUT only rows belonging to this recipe
$instructions_sql = 'SELECT step_number, instruction, image
                     FROM instructions
                     WHERE recipe_id = ?
                     ORDER BY step_number';


$instructions_stmt = mysqli_prepare($conn, $instructions_sql);

// fetch all rows in instructions since loading many steps
mysqli_stmt_bind_param($instructions_stmt, 'i', $recipe_id);
mysqli_stmt_execute($instructions_stmt);
$instructions_result = mysqli_stmt_get_result($instructions_stmt);
$instructions = mysqli_fetch_all($instructions_result, MYSQLI_ASSOC);



function escape_html(string $text): string {
  return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
?>





<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css?v=10">

<!-- print title of clicked recipe-->
    <title><?= escape_html($recipe['title']); ?></title>
</head>
<body>

  <div class="centered-container">
  <a href="index.php" class="round-button">← Back to Recipes</a>
  </div>  

  <br><br>
  

<main class="recipe-page">


<!-- AI assisted code -->
<!-- set up my page structure I want to diplay my title, subtitle, 
 main_image, description, category, servings, steps, instructions, 
 and their subsequent imges. How do I do this with the data in my php admin? -->
        
      <!-- individual recipe info. some info doesnt exist like img -->
        <h1>&diams; <?= escape_html($recipe['title']); ?> &diams;</h1>


        <?php if (!empty($recipe['subtitle'])) : ?>
            <h2><?= escape_html($recipe['subtitle']); ?></h2>
        <?php endif; ?>


        <?php if (!empty($recipe['main_image'])) : ?>
        <img
            src="<?= escape_html($recipe['main_image']); ?>"
            alt="<?= escape_html($recipe['title']); ?>">
        <?php endif; ?>

        
        <p><?= escape_html($recipe['description']); ?></p>
        <p>Category: <?= escape_html($recipe['category']); ?></p>
        <p>Servings: <?= (int) $recipe['servings']; ?></p>


        <?php if (!empty($recipe['ingredients_image'])) : ?>
        <img
            src="<?= escape_html($recipe['ingredients_image']); ?>"
            alt="Ingredients for <?= escape_html($recipe['title']); ?>">
        <?php endif; ?>




<section class="ingredients-container">
  <h2>Ingredients</h2>
<ul>
  <?php for ($i = 1; $i <= 10; $i++) : ?>
    <?php $ingredient = $recipe['ingredient_' . $i]; ?>
    <?php if (!empty($ingredient)) : ?>
      <li><?= escape_html($ingredient); ?></li>
    <?php endif; ?>
  <?php endfor; ?>
</ul>
</section>
<!-- count from 1 - 10 each time building ingredient -->


<?php if (!empty($recipe['tools'])) : ?>
<div class="recipe-note">
  <h2>Tools</h2>
  <p><?= escape_html($recipe['tools']); ?></p>
</div>
<?php endif; ?>


<h2>Instructions</h2>

<?php foreach ($instructions as $step) : ?>
    <section class="instruction-step">
    <h3>Step <?= (int) $step['step_number']; ?></h3>


    <p><?= escape_html($step['instruction']); ?></p>


    <?php if (!empty($step['image'])) : ?>
        <img
        src="<?= escape_html($step['image']); ?>"
        alt="Step <?= (int) $step['step_number']; ?>">
    <?php endif; ?>
    </section>
<?php endforeach; ?>



<!-- tips section...most likely empty -->
<?php if (!empty($recipe['tips'])) : ?>
<div class="recipe-note">
  <h2>Tips</h2>
  <p><?= escape_html($recipe['tips']); ?></p>
</div>
<?php endif; ?>


</main>

<br><br><br>

  <div class="centered-container">
  <a href="index.php" class="round-button">← Back to Recipes</a>
  </div>  

</body>
</html>