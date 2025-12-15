<?php
// Initialize variables
<?php
$nameErr = $emailErr = $passwordErr = $confirmPasswordErr = "";
$name = $email = $password = $confirmPassword = "";
$successMsg = "";
$errorMsg = "";

// Process form when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $isValid = true;
    
    // Validate name
    if (empty($_POST["name"])) {
        $nameErr = "Name is required";
        $isValid = false;
    } else {
        $name = trim($_POST["name"]);
        if (strlen($name) < 2) {
            $nameErr = "Name must be at least 2 characters";
            $isValid = false;
        }
    }
    
    // Validate email
    if (empty($_POST["email"])) {
        $emailErr = "Email is required";
        $isValid = false;
    } else {
        $email = trim($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr = "Invalid email format";
            $isValid = false;
        }
    }
    
    // Validate password
    if (empty($_POST["password"])) {
        $passwordErr = "Password is required";
        $isValid = false;
    } else {
        $password = $_POST["password"];
        
        // Password criteria: minimum 8 characters, at least one special character
        if (strlen($password) < 8) {
            $passwordErr = "Password must be at least 8 characters";
            $isValid = false;
        } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $passwordErr = "Password must contain at least one special character";
            $isValid = false;
        }
    }
    
    // Validate confirm password
    if (empty($_POST["confirmPassword"])) {
        $confirmPasswordErr = "Please confirm your password";
        $isValid = false;
    } else {
        $confirmPassword = $_POST["confirmPassword"];
        if ($password !== $confirmPassword) {
            $confirmPasswordErr = "Passwords do not match";
            $isValid = false;
        }
    }
    
    // If all validations pass, save user data
    if ($isValid) {
        try {
            $jsonFile = "users.json";
            
            // Read existing users
            if (file_exists($jsonFile)) {
                $jsonData = file_get_contents($jsonFile);
                $users = json_decode($jsonData, true);
                
                // Check if json_decode failed
                if ($users === null) {
                    $users = [];
                }
            } else {
                $users = [];
            }
            
            // Check if email already exists
            $emailExists = false;
            foreach ($users as $user) {
                if ($user['email'] === $email) {
                    $emailExists = true;
                    break;
                }
            }
            
            if ($emailExists) {
                $emailErr = "This email is already registered";
            } else {
                // Hash the password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Create new user array
                $newUser = [
                    "name" => $name,
                    "email" => $email,
                    "password" => $hashedPassword,
                    "registered_at" => date("Y-m-d H:i:s")
                ];
                
                // Add new user to users array
                $users[] = $newUser;
                
                // Convert to JSON and save
                $jsonData = json_encode($users, JSON_PRETTY_PRINT);
                
                if (file_put_contents($jsonFile, $jsonData)) {
                    $successMsg = "Registration successful! Welcome, " . htmlspecialchars($name) . "!";
                    // Clear form fields
                    $name = $email = $password = $confirmPassword = "";
                } else {
                    $errorMsg = "Error: Unable to save user data. Please check file permissions.";
                }
            }
            
        } catch (Exception $e) {
            $errorMsg = "An error occurred: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration System</title>
</head>
<body>
    <h1>User Registration</h1>
    
    <?php if (!empty($successMsg)): ?>
        <p><strong style="color: green;"><?php echo $successMsg; ?></strong></p>
    <?php endif; ?>
    
    <?php if (!empty($errorMsg)): ?>
        <p><strong style="color: red;"><?php echo $errorMsg; ?></strong></p>
    <?php endif; ?>
    
    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <p>
            <label for="name">Full Name:</label><br>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>">
            <?php if (!empty($nameErr)): ?>
                <br><span style="color: red;"><?php echo $nameErr; ?></span>
            <?php endif; ?>
        </p>
        
        <p>
            <label for="email">Email Address:</label><br>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <?php if (!empty($emailErr)): ?>
                <br><span style="color: red;"><?php echo $emailErr; ?></span>
            <?php endif; ?>
        </p>
        
        <p>
            <label for="password">Password:</label><br>
            <input type="password" id="password" name="password">
            <br><small>Minimum 8 characters with at least one special character</small>
            <?php if (!empty($passwordErr)): ?>
                <br><span style="color: red;"><?php echo $passwordErr; ?></span>
            <?php endif; ?>
        </p>
        
        <p>
            <label for="confirmPassword">Confirm Password:</label><br>
            <input type="password" id="confirmPassword" name="confirmPassword">
            <?php if (!empty($confirmPasswordErr)): ?>
                <br><span style="color: red;"><?php echo $confirmPasswordErr; ?></span>
            <?php endif; ?>
        </p>
        
        <p>
            <button type="submit">Register</button>
        </p>
    </form>
    
    <hr>
    
    <h2>Registered Users (from users.json)</h2>
    <?php
    // Display all users from JSON file
    if (file_exists("users.json")) {
        $jsonData = file_get_contents("users.json");
        $users = json_decode($jsonData, true);
        
        if (!empty($users)) {
            echo "<ul>";
            foreach ($users as $user) {
                echo "<li>";
                echo "Name: " . htmlspecialchars($user['name']) . " | ";
                echo "Email: " . htmlspecialchars($user['email']) . " | ";
                echo "Registered: " . $user['registered_at'];
                echo "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p>No users registered yet.</p>";
        }
    } else {
        echo "<p>users.json file not found.</p>";
    }
    ?>
    
</body>
</html>