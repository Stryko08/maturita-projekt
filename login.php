<?php

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $meno = htmlspecialchars(trim($_POST['meno']));
    $priezvisko = htmlspecialchars(trim($_POST['priezvisko']));
    $email = htmlspecialchars(trim($_POST['email']));
    $telefon = htmlspecialchars(trim($_POST['telefon']));

    
    if (!empty($meno) && !empty($priezvisko) && !empty($email) && !empty($telefon)) {
        
        
        echo "<h2>Úspešne prihlásený!</h2>";
        echo "<p>Ďakujeme za prihlásenie, <strong>$meno $priezvisko</strong>.</p>";
        echo "<p>Na váš e-mail (<strong>$email</strong>) a telefónne číslo (<strong>$telefon</strong>) vám pošleme ďalšie pokyny k vášmu kurzu.</p>";
        echo '<br><a href="index.html">Späť na hlavnú stránku</a>';
    } else {
        echo "<p>Prosím, vyplňte všetky povinné polia. <a href='login.html'>Skúsiť znova</a></p>";
    }
} else {
    
    header("Location: login.html");
    exit();
}


?>