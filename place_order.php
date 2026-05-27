<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: index.html');
    exit();
}

if (!in_array($_SESSION['role'], ['employee', 'student'])) {
    header('Location: index.html');
    exit();
}

require_once 'config/database.php';

$menu_stmt = $pdo->prepare("SELECT id, menu_name, meal_type, day FROM menu WHERE day IN ('monday','tuesday','wednesday','thursday','friday') ORDER BY FIELD(day,'monday','tuesday','wednesday','thursday','friday'), FIELD(meal_type,'breakfast','lunch','dinner')");
$menu_stmt->execute();
$all_menus = $menu_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="all.min.css">
    <link rel="stylesheet" href="place_order.css">
</head>
<body>
 
<div class="content-order">
    <div class="header">
        this is head
    </div>
       <div class="content">
    <div class="container-order">
        <div class="left-order">
            <label for="day">Select day</label>
            <select name="day" id="day">
                <option value="">Day</option>
                <option value="monday">Monday</option>
                <option value="tuesday">Tuesday</option>
                <option value="wednesday">Wednesday</option>
                <option value="thursday">Thursday</option>
                <option value="friday">Friday</option>
            </select>
            <label for="meal_type">Meal type</label>
            <select name="meal_type" id="meal_type">
                <option value="">All meal types</option>
                <option value="breakfast">Breakfast</option>
                <option value="lunch">Lunch</option>
                <option value="dinner">Dinner</option>
            </select>

            <select name="menu_name" id="menu_name" class="menu-name">
                <option value="">Select menu</option>
            </select>
            <div class="button">
                <div><button type="button" class="cancel-btn" id="cancelBtn">cancel</button></div>
                <div><button type="button" class="send-btn" id="sendOrderBtn"><i class="fa-solid fa-paper-plane"></i>send order</button></div>
            </div>

        </div>

        <div class="right-order">

            <h1 class="h-summary"> <i  class="fa-regular fa-clipboard"></i>order sumary</h1>
            <div class="order-summary">
                <div class="left">username </div>
                <div class="right"> <?php echo  htmlspecialchars($_SESSION['username'] ??  ''); ?></div>

            </div>


            <div class="order-summary">
                <div class="left">role</div>
                <div class="right" id="summaryRole"><?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?></div>
            </div>
          
            <div class="order-summary">

                <div class="left">department</div>
                <div class="right" id="summaryDepartment"><?php echo htmlspecialchars($_SESSION['department'] ?? ''); ?></div>
            </div>
            
            <div class="order-summary">
                <div class="left">order date</div>
                <div class="right" id="summaryOrderDate"><?php echo htmlspecialchars(date('Y-m-d')); ?></div>
            </div>
            <div class="order-summary">
                <div class="left">menu</div>
                <div class="right" id="summaryMenu">menu</div>
            </div>
            <div class="order-summary">
                <div class="left">meal</div>
                <div class="right" id="summaryMeal">lunch</div>
            </div>

            <div id="statusMessage" style="text-align:center; margin-top: 20px; color:#4f46e5;">Bado hakuna order iliyochaguliwa.</div>

            <div style="text-align: center;"><button class="btn-confirm" type="button" id="confirmOrderBtn" disabled><i class="fa-regular fa-circle-check"></i> Confirm order</button></div>
            
        </div>

       
<script>
const daySelect = document.getElementById('day');
const mealSelect = document.getElementById('meal_type');
const menuSelect = document.getElementById('menu_name');
const sendBtn = document.getElementById('sendOrderBtn');
const confirmBtn = document.getElementById('confirmOrderBtn');
const cancelBtn = document.getElementById('cancelBtn');
const statusMessage = document.getElementById('statusMessage');

let lastOrder = null;

function setMenuPlaceholder(text) {
    menuSelect.innerHTML = '';
    const option = document.createElement('option');
    option.value = '';
    option.textContent = text;
    menuSelect.appendChild(option);
}

function setStatusMessage(text, isError = false) {
    statusMessage.textContent = text;
    statusMessage.style.color = isError ? '#b91c1c' : '#0f766e';
}

function clearStatusMessage() {
    statusMessage.textContent = 'No order selected.';
    statusMessage.style.color = '#4f46e5';
}

function isToday(day) {
    const todayName = new Date().toLocaleDateString('en-US', { weekday: 'long' }).toLowerCase();
    return day.toLowerCase() === todayName;
}

function loadMenuOptions() {
    const day = daySelect.value;
    const mealType = mealSelect.value;

    if (!day) {
        setMenuPlaceholder('Select day first');
        return;
    }

    if (!isToday(day)) {
        setMenuPlaceholder('Only today is allowed');
        setStatusMessage('You can only order for today.', true);
        return;
    }

    setMenuPlaceholder('Loading menu...');
    const messageDay = day.charAt(0).toUpperCase() + day.slice(1);
    const loadingText = mealType ? `Loading ${mealType} menu for ${messageDay}...` : `Loading all menus for ${messageDay}...`;
    setStatusMessage(loadingText, false);

    fetch(`api/get_day_menus.php?day=${encodeURIComponent(day)}&meal_type=${encodeURIComponent(mealType)}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                setMenuPlaceholder('No menu available');
                return;
            }

            const menus = data.menus || [];
            if (!menus.length) {
                setMenuPlaceholder('No menu found');
                setStatusMessage('No menu found for today.', true);
                return;
            }

            menuSelect.innerHTML = '';
            setStatusMessage(`Menu read from ${day} - ${mealType}. Select from menu.`);
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = 'Select menu';
            menuSelect.appendChild(defaultOption);

            menus.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.menu_name + ' (' + item.meal_type + ')';
                option.dataset.mealType = item.meal_type;
                menuSelect.appendChild(option);
            });
        })
        .catch(() => {
            setMenuPlaceholder('Unable to load menu');
        });
}

function updateSummary(menuText, mealText) {
    document.getElementById('summaryMeal').innerText = mealText || '---';
    document.getElementById('summaryMenu').innerText = menuText || '---';
}

function resetPage() {
    daySelect.value = '';
    mealSelect.value = '';
    setMenuPlaceholder('Select menu');
    updateSummary('menu', 'meal');
    confirmBtn.disabled = true;
    sendBtn.disabled = false;
    lastOrder = null;
    clearStatusMessage();
}

mealSelect.addEventListener('change', loadMenuOptions);
daySelect.addEventListener('change', loadMenuOptions);

sendBtn.addEventListener('click', () => {
    const menuId = menuSelect.value;
    const mealType = mealSelect.value;
    const day = daySelect.value;

    if (!day || !menuId) {
        alert('Please select Menu day before sending your order.');
        return;
    }

    if (!isToday(day)) {
        alert('You can order for today only. Please select day before sending order.');
        return;
    }

    const selectedOption = menuSelect.options[menuSelect.selectedIndex];
    const selectedMealType = selectedOption?.dataset?.mealType || mealType || 'All meals';

    fetch('api/orders.php?action=place_order', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `menu_id=${encodeURIComponent(menuId)}`
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const selectedMenu = menuSelect.options[menuSelect.selectedIndex].text;
                updateSummary(selectedMenu, selectedMealType);
                alert(data.message || ('Order imewasilishwa: ' + selectedMenu));
                setStatusMessage(`Order imefungwa kwa ${day} (${selectedMealType}): ${selectedMenu}`);
                confirmBtn.disabled = false;
                lastOrder = { day, mealType: selectedMealType, menuId, selectedMenu };
            } else {
                alert(data.error || 'Was an error during sending an order');
            }
        })
        .catch(error => {
            console.error(error);
            alert('internet problem. Try again.');
        });
});

confirmBtn.addEventListener('click', () => {
    if (!lastOrder) {
        alert('you have not placed order.');
        return;
    }
    alert(`Order confirmed successfully: ${lastOrder.selectedMenu} (${lastOrder.mealType}) kwa ${lastOrder.day}`);
    setStatusMessage(`order seccessfull! ${lastOrder.selectedMenu} selected for ${lastOrder.day}.`);
    confirmBtn.disabled = true;
    sendBtn.disabled = true;
    // Redirect back to userpage to see the new order
    setTimeout(() => {
        window.location.href = 'userpage.php';
    }, 1500);
});

cancelBtn.addEventListener('click', resetPage);
</script>

    </div>
    </div>
    </div>
     
</body>
</html>