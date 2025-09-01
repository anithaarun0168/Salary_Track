<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html>

<head>
    <title>Dashboard - Savvy Track</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-gray-100 p-6">
    <div class="max-w-6xl mx-auto bg-white p-6 rounded-xl shadow-lg">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold">Welcome, <?php echo $_SESSION['name']; ?> 👋</h2>
            <a href="logout.php" class="text-red-600 font-semibold">Logout</a>
        </div>

        <?php
        // ✅ Save Budget & Expenses
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['saveBudget'])) {
            $income = $_POST['income'];
            $savings = $_POST['savings'];

            $stmt = $conn->prepare("INSERT INTO budgets (user_id,income,savings) VALUES (?,?,?)");
            $stmt->bind_param("idd", $user_id, $income, $savings);
            $stmt->execute();
            $budget_id = $stmt->insert_id;

            if (!empty($_POST['expense_name'])) {
                foreach ($_POST['expense_name'] as $i => $ename) {
                    $amount = $_POST['expense_amount'][$i] ?? 0;
                    if (!empty($ename) && $amount > 0) {
                        $stmt = $conn->prepare("INSERT INTO expenses (budget_id,name,amount) VALUES (?,?,?)");
                        $stmt->bind_param("isd", $budget_id, $ename, $amount);
                        $stmt->execute();
                    }
                }
            }
        }

        // ✅ Fetch last budget for pie chart
        $res = $conn->query("SELECT * FROM budgets WHERE user_id=$user_id ORDER BY id DESC LIMIT 1");
        $budget = $res->fetch_assoc();
        $expenses = [];
        if ($budget) {
            $ex = $conn->query("SELECT * FROM expenses WHERE budget_id=" . $budget['id']);
            while ($row = $ex->fetch_assoc()) {
                $expenses[] = $row;
            }
        }

        // ✅ Handle filters (month/year)
        $monthFilter = $_GET['month'] ?? "";
        $yearFilter  = $_GET['year'] ?? "";

        $query = "SELECT * FROM budgets WHERE user_id=$user_id";
        if ($monthFilter && $yearFilter) {
            $query .= " AND MONTH(created_at)=$monthFilter AND YEAR(created_at)=$yearFilter";
        } elseif ($yearFilter) {
            $query .= " AND YEAR(created_at)=$yearFilter";
        }
        $query .= " ORDER BY id DESC";
        $history = $conn->query($query);

        // For dropdowns
        $years = $conn->query("SELECT DISTINCT YEAR(created_at) as y FROM budgets WHERE user_id=$user_id ORDER BY y DESC");

        // ✅ Fetch monthly spending trend
        $trendRes = $conn->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(income - savings) as spent 
        FROM budgets 
        WHERE user_id=$user_id 
        GROUP BY month 
        ORDER BY month ASC
    ");
        $trendMonths = [];
        $trendSpent = [];
        while ($t = $trendRes->fetch_assoc()) {
            $trendMonths[] = $t['month'];
            $trendSpent[]  = $t['spent'];
        }
        ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Left Side: Form + History -->
            <div>
                <!-- Budget Form -->
                <h3 class="text-xl font-semibold mb-3">➕ Add New Budget</h3>
                <form method="POST" class="space-y-3 bg-gray-50 p-4 rounded-lg shadow">
                    <input type="number" name="income" placeholder="Monthly Income" required class="w-full p-2 border rounded">
                    <input type="number" name="savings" placeholder="Desired Savings" required class="w-full p-2 border rounded">

                    <div id="expenseFields">
                        <div class="flex gap-2 mb-2">
                            <input name="expense_name[]" placeholder="Expense Name" class="w-1/2 p-2 border rounded">
                            <input name="expense_amount[]" type="number" placeholder="Amount" class="w-1/2 p-2 border rounded">
                        </div>
                    </div>
                    <button type="button" id="addExpense" class="bg-gray-300 px-4 py-2 rounded">+ Add Expense</button>
                    <button type="submit" name="saveBudget" class="bg-green-600 text-white px-4 py-2 rounded w-full">Save & Generate</button>
                </form>

                <!-- Filters -->
                <h3 class="text-xl font-semibold mt-6">📜 Past Budgets</h3>
                <form method="GET" class="flex gap-2 mb-3">
                    <select name="month" class="border p-2 rounded">
                        <option value="">All Months</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php if ($monthFilter == $m) echo "selected"; ?>>
                                <?php echo date("F", mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <select name="year" class="border p-2 rounded">
                        <option value="">All Years</option>
                        <?php while ($y = $years->fetch_assoc()): ?>
                            <option value="<?php echo $y['y']; ?>" <?php if ($yearFilter == $y['y']) echo "selected"; ?>>
                                <?php echo $y['y']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Filter</button>
                </form>

                <!-- History Table -->
                <div class="overflow-x-auto">
                    <table class="w-full border mt-3 text-sm">
                        <tr class="bg-gray-200 text-left">
                            <th class="p-2 border">Date</th>
                            <th class="p-2 border">Income</th>
                            <th class="p-2 border">Savings</th>
                            <th class="p-2 border">Expenses</th>
                        </tr>
                        <?php if ($history->num_rows > 0): ?>
                            <?php while ($b = $history->fetch_assoc()): ?>
                                <tr>
                                    <td class="p-2 border"><?php echo $b['created_at']; ?></td>
                                    <td class="p-2 border">₹<?php echo $b['income']; ?></td>
                                    <td class="p-2 border">₹<?php echo $b['savings']; ?></td>
                                    <td class="p-2 border">
                                        <?php
                                        $ex = $conn->query("SELECT * FROM expenses WHERE budget_id=" . $b['id']);
                                        while ($e = $ex->fetch_assoc()) {
                                            echo $e['name'] . ": ₹" . $e['amount'] . "<br>";
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="p-3 text-center text-gray-500">No records found</td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Right Side: Charts -->
            <div class="flex flex-col items-center justify-start">
                <h3 class="text-xl font-semibold mb-3">📊 Latest Budget Overview</h3>
                <canvas id="budgetChart" class="w-full max-w-md mb-6"></canvas>

                <h3 class="text-xl font-semibold mb-3">📈 Spending Trend (By Month)</h3>
                <canvas id="trendChart" class="w-full max-w-md"></canvas>
            </div>
        </div>
    </div>

    <script>
        // ✅ Add new expense inputs dynamically
        document.getElementById('addExpense').addEventListener('click', function() {
            let div = document.createElement('div');
            div.classList.add("flex", "gap-2", "mb-2");
            div.innerHTML = `<input name="expense_name[]" placeholder="Name" class="w-1/2 p-2 border rounded">
                     <input name="expense_amount[]" type="number" placeholder="Amount" class="w-1/2 p-2 border rounded">`;
            document.getElementById('expenseFields').appendChild(div);
        });

        // ✅ Pie Chart (Latest Budget)
        <?php if ($budget): ?>
            const ctx = document.getElementById('budgetChart').getContext('2d');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: ["Savings"
                        <?php foreach ($expenses as $ex) echo ',"' . $ex['name'] . '"'; ?>
                    ],
                    datasets: [{
                        data: [<?php echo $budget['savings'];
                                foreach ($expenses as $ex) echo ',' . $ex['amount']; ?>],
                        backgroundColor: ['#4CAF50', '#2196F3', '#FFC107', '#F44336', '#9C27B0', '#00BCD4', '#8BC34A']
                    }]
                }
            });
        <?php endif; ?>

        // ✅ Bar Chart (Spending Trend)
        const trendCtx = document.getElementById('trendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($trendMonths); ?>,
                datasets: [{
                    label: 'Total Spent',
                    data: <?php echo json_encode($trendSpent); ?>,
                    backgroundColor: '#42A5F5'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: '₹ Spent'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Month'
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>