<?php include 'db.php'; ?>
<!DOCTYPE html>
<html>

<head>
    <title>Login - Savvy Track</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded shadow-md w-96">
        <h2 class="text-2xl font-bold mb-4 text-center">Login</h2>

        <?php
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $email = $_POST['email'];
            $password = $_POST['password'];

            $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (password_verify($password, $row['password'])) {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['name'] = $row['name'];
                    header("Location: dashboard.php");
                    exit;
                } else {
                    echo "<p class='text-red-600'>❌ Invalid password.</p>";
                }
            } else {
                echo "<p class='text-red-600'>❌ User not found.</p>";
            }
        }
        ?>

        <form method="POST" class="space-y-3">
            <input type="email" name="email" placeholder="Email" required class="w-full p-2 border rounded">
            <input type="password" name="password" placeholder="Password" required class="w-full p-2 border rounded">
            <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded">Login</button>
        </form>

        <p class="mt-4 text-center">New user? <a href="register.php" class="text-blue-600">Register</a></p>
    </div>
</body>

</html>