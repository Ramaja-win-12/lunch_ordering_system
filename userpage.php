
<?php
session_start();

// Check kama user amelogin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: index.html");
    exit();
}

// Only allow employee/student
if (!in_array($_SESSION['role'], ['employee', 'student'])) {
    header("Location: index.html");
    exit();
}


?>

<?php
// Load DB and fetch today's menu
require_once 'config/database.php';
$db_error = '';
$today_menu_by_meal = [
    'breakfast' => 'No menu available',
    'lunch' => 'No menu available',
    'dinner' => 'No menu available',
];
$latest_order = null;
$today_order = null;
$orders_raw = [];
try {
  $todayDate = date('Y-m-d');
  $todayName = strtolower(date('l')); 

  $menu_stmt = $pdo->prepare("SELECT * FROM menu WHERE menu_date = ? OR day = ? ORDER BY FIELD(meal_type, 'breakfast','lunch','dinner')");
  $menu_stmt->execute([$todayDate, $todayName]);
  $today_menus = $menu_stmt->fetchAll(PDO::FETCH_ASSOC);

  // 
  $stmt = $pdo->prepare("
      SELECT o.*, m.menu_name, m.meal_type, m.day
      FROM orders o
      LEFT JOIN menu m ON o.menu_id = m.id
      WHERE o.user_id = ?
      ORDER BY o.order_date DESC
  ");

  $stmt->execute([$_SESSION['user_id']]);
  $orders_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $user_orders = [];
  foreach ($orders_raw as $o) {
      $user_orders[$o['menu_id']] = $o;
  }

  $today_menu_by_meal = [
      'breakfast' => 'No menu available',
      'lunch' => 'No menu available',
      'dinner' => 'No menu available',
  ];
  // Group today's menus by meal type so we can display multiple entries per meal
  $today_menu_groups = [
      'breakfast' => [],
      'lunch' => [],
      'dinner' => [],
  ];

  foreach ($today_menus as $menu) {
      $mt = strtolower($menu['meal_type'] ?? '');
      if ($mt && isset($today_menu_groups[$mt])) {
          $today_menu_groups[$mt][] = $menu['menu_name'];
      }
      if (!empty($menu['meal_type']) && isset($today_menu_by_meal[strtolower($menu['meal_type'])])) {
          $today_menu_by_meal[strtolower($menu['meal_type'])] = $menu['menu_name'];
      }
  }

  $latest_order = !empty($orders_raw) ? $orders_raw[0] : null;
  $today_order = null;
  foreach ($orders_raw as $o) {
      if (!empty($o['order_date']) && date('Y-m-d', strtotime($o['order_date'])) === $todayDate) {
          $today_order = $o;
          break;
      }
  }

  // Count pending orders for this user (for order status summary)
  $pending_count = 0;
  foreach ($orders_raw as $o) {
    if (isset($o['order_status']) && strtolower($o['order_status']) === 'pending') {
      $pending_count++;
    }
  }

} catch (Exception $e) {
  $today_menus = [];
  $user_orders = [];
  $db_error = $e->getMessage();
}

// debug helper (visit /userpage.php?debug=1)
if (isset($_GET['debug'])) {
  echo "<pre>todayDate=" . htmlspecialchars($todayDate ?? '') . "\n";
  echo "todayName=" . htmlspecialchars($todayName ?? '') . "\n";
  echo "user_id=" . htmlspecialchars($_SESSION['user_id']) . "\n\n";
  echo "today_menus=\n"; var_export($today_menus); echo "\n\norders_raw=\n"; var_export($orders_raw); echo "\n\nuser_orders=\n"; var_export($user_orders); echo "\n\ndb_error=\n"; var_export($db_error); echo "</pre>";
}
  // --- Fetch Monday's menu for the left card ---
  $mondayDate = date('Y-m-d', strtotime('monday this week'));
  $monday_menu_groups = [
      'breakfast' => [],
      'lunch' => [],
      'dinner' => [],
  ];
  try {
    $monday_stmt = $pdo->prepare("SELECT * FROM menu WHERE menu_date = ? OR day = 'monday' ORDER BY FIELD(meal_type, 'breakfast','lunch','dinner')");
    $monday_stmt->execute([$mondayDate]);
    $monday_menus = $monday_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($monday_menus as $menu) {
      $mt = strtolower($menu['meal_type'] ?? '');
      if ($mt && isset($monday_menu_groups[$mt])) {
        $monday_menu_groups[$mt][] = $menu['menu_name'];
      }
    }
  } catch (Exception $e) {
    $monday_menus = [];
  }

  // --- Weekly menus and user's orders for the week ---
  $startOfWeek = date('Y-m-d', strtotime('monday this week'));
  $endOfWeek = date('Y-m-d', strtotime('sunday this week'));
  $week_stmt = $pdo->prepare("SELECT * FROM menu WHERE menu_date BETWEEN ? AND ? ORDER BY menu_date, FIELD(meal_type, 'breakfast','lunch','dinner')");
  $week_stmt->execute([$startOfWeek, $endOfWeek]);
  $week_menus = $week_stmt->fetchAll(PDO::FETCH_ASSOC);
  $user_orders_week = [];
  if (!empty($week_menus)) {
    $weekMenuIds = array_column($week_menus, 'id');
    $ph = implode(',', array_fill(0, count($weekMenuIds), '?'));
    $order_q = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? AND menu_id IN ($ph)");
    $params = array_merge([$_SESSION['user_id']], $weekMenuIds);
    $order_q->execute($params);
    $orders_week = $order_q->fetchAll(PDO::FETCH_ASSOC);
    foreach ($orders_week as $ow) {
      $user_orders_week[$ow['menu_id']] = $ow;
    }
  }
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
  <link rel="stylesheet" href="all.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
         :root {
      --accent: #061a13;
      --accent-dark: #10704f;
      --muted: #6b7a80;
      --card: #ffffff;
   
      --bg: #f5faf7;
    }
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }
        header{
           background: linear-gradient(90deg, var(--accent), var(--accent-dark));
            padding: 15px;
            display: flex;
            column-gap: 100px;
            color:white;
            width: 100%;
            justify-content: space-between;
            align-items:center;
            height: 100px;
            top: 0;
            left: 0;
            right: 0;


        }
        .right{
          
            
        }
        .left{
            display: flex;
             align-items:center;
             padding-left:5px;

            margin-left:0;
        }
        .left ul{
            display:flex;
            gap:20px;
            justify-content:space-between;
            list-style:none;
    

        }
        .line{
            border-right:1px solid black;
            padding-right:5px;
            margin-right:5px;
         }
         .time_container{
            display:flex;
            justify-content:space-between;
            padding-left:30px;
            padding-right:30px;
           background-color: #0e3820;
                  border-bottom: 5px solid #0b7a54;
            padding-top: 30px;
            baorder-radius:10px;
            font-weight:bold;
            color:white
         }
         .content{
            display: flex;
            padding:40px;
            justify-content:space-between;
            gap:30px;
            
            
         }  
         table{
            border-collapse:collapse;
            width: 100%;
            margin-top:20px;
         }
            .card_order{
                    background: var(--card);
                margin-left:50px;
                width:500px;
                height:350px;
                display:flex;
                flex-direction:column;
                justify-content:space-between;
                align-items:center;
                text-align:center;
                transform: translateY(-1px);
                box-shadow: 0 12px 24px black;
                border-radius: 5px;
                padding-top: 15px;
                padding-left:30px;
                padding-right:30px;
                column-gap: 30px;
            }
            .card_order .meal{
                width:100%;
                display:flex;
                flex-direction:column;
                align-items:center;
                gap:12px;
            }
            .card_order .meal p{
                width:100%;
                margin:0;
                text-align:center;
            }
            .card_order_status{
                 transform: translateY(-1px);
                box-shadow: 0 12px 24px black;
                     background: var(--card);
                margin-right:30px;
                width:650px;
                height:300px;
                display:flex;
                flex-direction:column;
                justify-content:flex-start;
                border-radius: 5px;
                padding-top: 20px;
                padding-left: 20px;
                padding-right: 20px;
            }
            .table_status{
                width:100%;
                border:none;
            }
            .today-order-row td {
                background-color: #ecfdf5;
                color: #134e4a;
                font-weight: 600;
                padding: 12px 10px;
            }
            .latest-order-summary {
                margin-top: 16px;
                padding: 16px;
                border-radius: 12px;
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                color: #111827;
            }
            .latest-order-summary strong {
                display: block;
                margin-bottom: 8px;
                color: #0f172a;
            }
          th {
                
                    background-color: #162e20;
                      color:white;
                       font-weight:600;
                        padding:12px;
                        margin-left:20px;
                        padding-top: 15px;
                        text-align: left;
                       
                        padding: 10px;


                
            }
            th,td{
                
                text-align: left;
                 padding: 8px;
                 justify-content: center;
                 padding-left:5px;

            }
            tr:nth-child(even){
                background-color:#f2f2f2;
            }
            tr{

            }

            button {
                background-color: #16A34A;
                color: white;
                font-weight:700;
                border: none;
                border-radius: 12px;
                cursor: pointer;
                width: 220px;
                height: 50px;
                font-weight: bold;
                display:inline-flex;
                align-items:center;
                justify-content:center;
                margin: 0 auto 30px auto;
                transition:transform 0.18s ease, box-shadow .18s ease, background 0.18s;

               
              

            
            }
            button:hover{
                transform: translateY(-1px);
                box-shadow:0 12px 24px rgba(14, 84, 58, 0.12);
            

                }
            button a{
                text-decoration:none;
                color: inherit;
                width:100%;
                height:100%;
                display:flex;
                align-items:center;
                justify-content:center;
            }

            
            
            
            .time{
                display:flex;
                justify-content: space-between;
                gap: 20px;
            }
            .time_count{
             
                width: 200px;
                height: 50px;
                text-align: center;
                align-items: center;
                padding-top: 5px;
                border-radius: 10px;
                color:white;


            }
            #time{
             
            }
            .day{
                display: flex;
                color:white;
                font-weight: bold;
            }
            i{
                width: 50px;
                height: 20px;
            }
            a{
                text-decoration: none;
                color: red;
                display: flex;
                
                

            }
            .breakfast{
                margin-bottom:20px;
            }

            li{
                display: flex;
                list-style: none;
            }
            header p{
                margin: 0;
                font-size: 18px;
                 line-height: 1;
            }
            .meal{
                text-align: left;
                align-items: left;
                display:block;
            }
            .section-card{
                 background: var(--bg);
                margin: 20px 20px 20px 20px;
                border-radius:10px;
            }
            body{
                font-family:'Segoe UI', Tahoma,Arial,sans-serif;
            }
            .content {
                display: flex;
                padding: 40px;
                justify-content: space-between;
                gap: 30px;
                flex-wrap: wrap;
            }
            .card_order {
                width: 500px;
                max-width: 100%;
                margin: 0;
            }
            .card_order_status {
                width: 650px;
                max-width: 100%;
                margin: 0;
            }
            .time_container {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 20px;
                padding: 30px;
            }
            .time, .day {
                display: flex;
                align-items: center;
                gap: 12px;
                color: white;
            }
            .time {
                flex: 1 1 auto;
                min-width: 220px;
                justify-content: flex-start;
            }
            .day {
                flex: 0 0 auto;
                justify-content: flex-end;
                text-align: right;
                font-weight: bold;
            }
            .time_count {
                width: 140px;
                min-width: 140px;
                padding: 10px;
                border-radius: 10px;
                background: rgba(255,255,255,0.08);
            }
            @media (max-width: 1024px) {
                header {
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 12px;
                    height: auto;
                    padding: 20px;
                }
                .left ul {
                    flex-wrap: wrap;
                    gap: 10px;
                }
                .time_container {
                    padding: 20px;
                }
                .content {
                    padding: 20px;
                }
                .card_order, .card_order_status {
                    max-width: 100%;
                }
                button {
                    width: 100%;
                }
                .table_status {
                    overflow-x: auto;
                    display: block;
                }
            }
            @media (max-width: 720px) {
                .time_container {
                    flex-direction: column;
                    align-items: stretch;
                }
                .time, .day {
                    flex-direction: column;
                    align-items: flex-start;
                }
                .left ul {
                    flex-direction: column;
                    align-items: flex-start;
                }
                header p {
                    font-size: 16px;
                }
                .card_order, .card_order_status {
                    margin-left: 0;
                    margin-right: 0;
                    padding: 20px 10px;
                }
                th, td {
                    padding: 10px 8px;
                    font-size: 0.95rem;
                }
            }
        

    </style>
</head>
<body> 
    <header>
         <div class="right" >
            <p style=" color:blue; font-weight:bold">Lunch ordering sytem </p>
          
            
         </div>
    </div>
    <div class="left">
        <ul>
            <li class="line" id ="username"><i class="fa fa-user"></i> <?php echo htmlspecialchars($_SESSION['username'] ?? '' ); ?></li>
            
            <li class="line"><?php echo htmlspecialchars($_SESSION['department'] ?? '');?></li>
            <li> <a href="logout.php" style="color: red);text-decoration: none;" > <i class="fa fa-right-from-bracket"></i>Logout</a></li>
        </ul>
</div>
       
    
   
    </header>
     
    <div class="time_container"> 
        <div class="time" style="color:white;">Time remaining to order 
            <div class="time_count" id="countdown">
                00:00:00</div>
    </div>


           
    
        <div class="day"> Today is  :  <div id="day">day</div></div>

    
    </div>


         <div class="section-card">
    <section class="content">
        <div class="card_order">
                <h1>Monday's Menu</h1>
                <p style="margin-bottom: 16px; color: #4b5563;">Menu items are loaded from the meal plan for Monday.</p>
                <div class="meal">
                    <?php
                    $meals_order = ['breakfast', 'lunch', 'dinner'];
                    foreach ($meals_order as $meal_key):
                        $display = 'No menu available';
                        if (!empty($monday_menu_groups[$meal_key])) {
                            // join multiple menu names with comma and show uppercase
                            $display = mb_strtoupper(implode(', ', $monday_menu_groups[$meal_key]), 'UTF-8');
                        }
                    ?>
                        <p class="<?php echo $meal_key; ?>"><?php echo ucfirst($meal_key); ?> - <?php echo htmlspecialchars($display); ?></p>
                    <?php endforeach; ?>
                </div>
            <button id="ordernow"><a href="place_order.php">order now</a></button>
        
            <script>
               const today =new Date();
document.getElementById('day').innerHTML=

today.toLocaleDateString("en-GB",{
weekday:"long",
day:"2-digit",
month:"long",
year:"numeric"
});

            </script>


        </div>
         <script>
                function updateTimer(){
                    const now = new Date();
                    const todayOpen = new Date(now);
                    const todayClose = new Date(now);
                    todayOpen.setHours(1, 0, 0, 0);
                    todayClose.setHours(3, 0, 0, 0);

                    let target;
                    let statusText = 'Time remaining to order';
                    let orderEnabled = false;

                    if (now < todayOpen) {
                        target = todayOpen;
                        statusText = 'Orders open at 01:00 AM';
                        orderEnabled = false;
                    } else if (now >= todayOpen && now < todayClose) {
                        target = todayClose;
                        statusText = 'Time remaining to order';
                        orderEnabled = true;
                    } else {
                        const nextOpen = new Date(now);
                        nextOpen.setDate(nextOpen.getDate() + 1);
                        nextOpen.setHours(1, 0, 0, 0);
                        target = nextOpen;
                        statusText = 'Orders reopen at 01:00 AM';
                        orderEnabled = false;
                    }

                    const diff = target - now;
                    const countdownEl = document.getElementById('countdown');
                    const orderBtn = document.getElementById('ordernow');

                    if (diff <= 0) {
                        countdownEl.innerHTML = '00:00:00';
                        orderBtn.disabled = true;
                        return;
                    }

                    const h = Math.floor(diff / (1000 * 60 * 60));
                    const m = Math.floor((diff / (1000 * 60)) % 60);
                    const s = Math.floor((diff / 1000) % 60);

                    countdownEl.innerHTML =
                        String(h).padStart(2, '0') + ':' +
                        String(m).padStart(2, '0') + ':' +
                        String(s).padStart(2, '0');

                    orderBtn.disabled = !orderEnabled;
                }

                setInterval(updateTimer, 1000);
                updateTimer();
               
            </script>
        <div class="card_order_status">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h1 style="margin: 0;"><i class="fa fa-clipboard-list" aria-hidden="true" style="margin-right:8px;"></i> Today's Order</h1>
                <a href="#" onclick="toggleFullOrderHistory(event)" style="color: #16A34A; text-decoration: underline; font-weight: bold; white-space: nowrap; margin-left: 20px;"><i class="fa fa-calendar-alt" aria-hidden="true" style="margin-right:6px;"></i> View All Orders</a>
            </div>
            <table class="table_status">
                <tbody id="today_orders_table">
                    <tr>
                          <th>Order ID</th>
                          <th>Order Date</th>
                          <th>Meal Type</th>
                          <th>Menu Name</th>
                          <th>Status</th>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="full_order_history_section" class="card_order_status" style="display: none; margin-top: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h1 style="margin: 0;"><i class="fa fa-scroll" aria-hidden="true" style="margin-right:8px;"></i> Complete Order History</h1>
                <button class="view_all_btn" onclick="closeFullOrderHistory()" style="margin-bottom: 0; background-color: #666; color: #fff; border: none; padding: 8px 12px; border-radius:6px;"><i class="fa fa-times" aria-hidden="true" style="margin-right:6px;"></i> Close</button>
            </div>
            <table class="table_status">
                <tbody id="all_orders_table">
                    <tr>
                          <th>Order ID</th>
                          <th>Order Date</th>
                          <th>Meal Type</th>
                          <th>Menu Name</th>
                          <th>Status</th>
                    </tr>
                </tbody>
            </table>
        </div>

   <script>
   // Poll for order status updates every 5 seconds
   function pollOrderUpdates() {
       console.log('Polling orders...');
       fetch('api/orders.php?action=get_user_orders')
           .then(response => response.json())
           .then(data => {
               console.log('Order data received:', data);
               if (data.success && data.orders !== undefined) {
                   // === Update TODAY's order table ===
                   const todayTbody = document.querySelector('#today_orders_table tbody');
                   if (todayTbody) {
                       // Remove all rows except header
                       const rows = Array.from(todayTbody.querySelectorAll('tr'));
                       rows.forEach((row) => {
                           const hasHeader = row.querySelector('th');
                           if (!hasHeader) {
                               row.remove();
                           }
                       });
                       
                       // Add today's order
                       if (data.today_order) {
                           console.log('Adding today order:', data.today_order);
                           const todayRow = document.createElement('tr');
                           todayRow.className = 'today-order-row';
                           todayRow.innerHTML = `
                               <td>${data.today_order.id || 'N/A'}</td>
                               <td>${data.today_order.order_date || 'N/A'}</td>
                               <td>${data.today_order.meal_type || ''}</td>
                               <td>${data.today_order.menu_name || ''}</td>
                               <td>${data.today_order.order_status || ''}</td>
                           `;
                           todayTbody.appendChild(todayRow);
                       } else {
                           console.log('No today order');
                           const noOrderRow = document.createElement('tr');
                           noOrderRow.innerHTML = `<td colspan="5" style="text-align: center; padding: 20px;">You have not placed an order for today yet.</td>`;
                           todayTbody.appendChild(noOrderRow);
                       }
                   }
                   
                   // === Update ALL orders table (for history section) ===
                   const allTbody = document.querySelector('#all_orders_table tbody');
                   if (allTbody) {
                       // Remove all rows except header
                       const rows = Array.from(allTbody.querySelectorAll('tr'));
                       rows.forEach((row) => {
                           const hasHeader = row.querySelector('th');
                           if (!hasHeader) {
                               row.remove();
                           }
                       });
                       
                       // Add all orders
                       if (data.orders && data.orders.length > 0) {
                           data.orders.forEach(order => {
                               console.log('Adding order:', order);
                               const newRow = document.createElement('tr');
                               newRow.setAttribute('data-order-id', order.id);
                               newRow.innerHTML = `
                                   <td>${order.id}</td>
                                   <td>${order.order_date || 'N/A'}</td>
                                   <td>${order.meal_type || ''}</td>
                                   <td>${order.menu_name || ''}</td>
                                   <td>${order.order_status || ''}</td>
                               `;
                               allTbody.appendChild(newRow);
                           });
                       } else {
                           console.log('No orders found, showing empty message');
                           const emptyRow = document.createElement('tr');
                           emptyRow.innerHTML = `<td colspan="5" style="text-align: center; padding: 20px;">You have not placed any orders yet.</td>`;
                           allTbody.appendChild(emptyRow);
                       }
                   }
               } else {
                   console.log('API response not successful:', data);
               }
           })
           .catch(error => {
               console.error('Order update poll error:', error);
           });
   }
   
   // Start polling every 5 seconds
   console.log('Starting order polling...');
   setInterval(pollOrderUpdates, 5000);
   // Initial poll on page load
   setTimeout(pollOrderUpdates, 500);
   
   // Toggle full order history visibility
   function toggleFullOrderHistory(e) {
       e.preventDefault();
       const section = document.getElementById('full_order_history_section');
       section.style.display = 'block';
   }
   
   function closeFullOrderHistory() {
       const section = document.getElementById('full_order_history_section');
       section.style.display = 'none';
   }
   </script>
   
</body>
</html>