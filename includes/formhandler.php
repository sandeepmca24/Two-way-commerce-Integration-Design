<?php
    if (isset($_GET['name'])) {
        $name = htmlspecialchars($_GET['name']);
        echo "<p>Hello, $name!</p>";
    } else {
        echo "<p>Hello, Guest!</p>";
    }                   
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = htmlspecialchars($_POST['name']);
        echo "<p>Form submitted! Hello, $name!</p>";
    }
?>