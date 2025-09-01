<?php include 'db.php'; ?>
<!DOCTYPE html>
<html>

<head>
    <title>Register - Savvy Track</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded shadow-md w-96">
        <h2 class="text-2xl font-bold mb-4 text-center">Register</h2>

        <?php
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $name = $_POST['name'];
            $email = $_POST['email'];
            $phone = $_POST['phone'];
            $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

            $stmt = $conn->prepare("INSERT INTO users (name,email,phone,password) VALUES (?,?,?,?)");
            $stmt->bind_param("ssss", $name, $email, $phone, $password);

            if ($stmt->execute()) {
                echo "<p class='text-green-600'>✅ Registration successful! <a href='login.php' class='text-blue-600'>Login here</a></p>";
            } else {
                echo "<p class='text-red-600'>⚠️ Error: " . $conn->error . "</p>";
            }
        }
        ?>

        <form method="POST" class="space-y-3">
            <input type="text" name="name" placeholder="Full Name" required class="w-full p-2 border rounded">
            <input type="email" name="email" placeholder="Email" required class="w-full p-2 border rounded">
            <input type="text" name="phone" placeholder="Phone" required class="w-full p-2 border rounded">
            <input type="password" name="password" placeholder="Password" required class="w-full p-2 border rounded">
            <button type="submit" class="w-full bg-green-600 text-white py-2 rounded">Register</button>
        </form>

        <p class="mt-4 text-center">Already have an account? <a href="login.php" class="text-blue-600">Login</a></p>
    </div>
</body>

</html>