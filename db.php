    <?php
    $servername = "localhost";
    $user = "JM";
    $pass = "Dm.nt*rk20kTVG9T";
    $port = "3306";
    $db = "sg_management_system";

    $conn = new mysqli($servername, $user, $pass, $db);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    ?>
