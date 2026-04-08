<?php
    require_once '/xampp/htdocs/Thesis/db_connect.php';
    include 'materials_backend/faculty_fetch.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Classes Display</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>Faculty Classes Test</h2>
        
        <?php if (!empty($classes)): ?>
            <?php foreach ($classes as $categoryKey => $categoryClasses): ?>
                <div class="mb-4">
                    <h4><?php echo ucfirst(str_replace('_', ' ', $categoryKey)); ?></h4>
                    <div class="border rounded p-3">
                        <?php if (!empty($categoryClasses)): ?>
                            <?php foreach ($categoryClasses as $class): ?>
                                <div class="border rounded p-2 mb-2 bg-light">
                                    <strong><?php echo htmlspecialchars($class['classname']); ?></strong>
                                    <small class="text-muted">(ID: <?php echo $class['usercourseid']; ?>)</small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No classes in this category</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-warning">No classes found or database connection issue.</div>
        <?php endif; ?>
        
        <hr>
        <h5>Debug Information:</h5>
        <pre><?php print_r($classes); ?></pre>
    </div>
</body>
</html>
