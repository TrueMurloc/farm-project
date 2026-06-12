<!-- inc_dropdown.php -->
<div class="dropdown" style="margin-left: 20px;">
    <button class="btn btn-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
        Меню
    </button>
    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton">
        <li><a class="dropdown-item" href="profile.php">Профіль</a></li>
        <li><a class="dropdown-item" href="logout.php" onclick="confirmLogout(event)">Вийти</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="#" onclick="toggleDarkMode()">Темний режим</a></li>
    </ul>
</div>
