<?php /* Starts PHP setup for the shared page header */
$pageTitle = isset($pageTitle) ? $pageTitle : 'Spend Smart'; // Sets a default browser tab title
$activePage = isset($activePage) ? $activePage : ''; // Tracks which nav link should be highlighted
$showNav = isset($showNav) ? $showNav : true; // Controls whether the top navbar is displayed
$navItems = [ // Lists all main navigation links in order
  ['id' => 'n1', 'href' => 'index.php', 'label' => 'Dashboard'], // Dashboard page nav item
  ['id' => 'n2', 'href' => 'add.php', 'label' => 'Add'], // Add Transaction page nav item
  ['id' => 'n3', 'href' => 'transactions.php', 'label' => 'Transactions'], // Transactions page nav item
  ['id' => 'n4', 'href' => 'budget.php', 'label' => '50/30/20'], // 50/30/20 Budget page nav item
  ['id' => 'n5', 'href' => 'settings.php', 'label' => 'Settings'], // Settings page nav item
]; // Ends the navigation links list
/* Ends PHP header setup */ ?>
<!DOCTYPE html> <!-- Declares this document as HTML5 -->
<html lang="en"> <!-- Root element with English language set -->
<head> <!-- Holds page metadata and linked stylesheets -->
  <meta charset="utf-8"> <!-- Sets UTF-8 text encoding for all symbols -->
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- Makes the page scale properly on mobile screens -->
  <title><?php echo e($pageTitle); ?> | Spend Smart</title> <!-- Sets a safely escaped browser tab title -->
  <link rel="stylesheet" href="style.css"> <!-- Links the external CSS file -->
</head> <!-- Ends the head section -->
<body> <!-- Starts the visible page content -->
<?php if ($showNav): /* Shows the top navbar on authenticated app pages */ ?>
  <header> <!-- Top sticky header containing navigation -->
    <nav aria-label="Main navigation"> <!-- Main navigation bar across app pages -->
      <a href="index.php" class="brand"> <!-- Brand link pointing back to Dashboard -->
        <img src="logo.svg" alt="Spend Smart logo" class="brand-logo" width="22" height="22"> <!-- App logo image with descriptive alt text -->
        <span>Spend Smart</span> <!-- Displays the app brand name -->
      </a> <!-- Ends the brand link -->
      <div class="nav-links"> <!-- Groups the main page navigation links -->
<?php foreach ($navItems as $item): /* Loops through each navigation link */ ?>
<?php $isActive = ($item['href'] === $activePage); /* Checks if this link is the current page */ ?>
        <a href="<?php echo $item['href']; ?>" id="<?php echo $item['id']; ?>"<?php echo $isActive ? ' class="active" aria-current="page"' : ''; ?>><?php echo $item['label']; ?></a> <!-- Outputs one navigation link -->
<?php endforeach; /* Ends the navigation links loop */ ?>
      </div> <!-- Ends the navigation links group -->
<?php if (!empty($currentUser)): /* Shows username and logout button when signed in */ ?>
      <div id="nav-user"> <!-- Right-side container for user info and logout link -->
        <span>@<?php echo e($currentUser['username']); ?></span> <!-- Displays the signed-in username safely -->
        <a href="logout.php" class="btn grey nav-logout">Log out</a> <!-- Ends the PHP session and returns to login -->
      </div> <!-- Ends the navbar user area -->
<?php endif; /* Ends signed-in user badge check */ ?>
    </nav> <!-- Ends the navigation bar -->
  </header> <!-- Ends the top header -->
<?php endif; /* Ends the optional navbar block */ ?>
