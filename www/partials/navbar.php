<?php
$active = $active ?? '';

$navItems = [
    'index'         => ['index.php', '首页'],
    'add_notice'    => ['add_notice.php', '添加公告'],
    'search_notice' => ['search_notice.php', '查询公告'],
];
?>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <svg class="logo-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M19 3H5C3.89543 3 3 3.89543 3 5V19C3 20.1046 3.89543 21 5 21H19C20.1046 21 21 20.1046 21 19V5C21 3.89543 20.1046 3 19 3Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M7 7H17M7 12H17M7 17H13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <h1>公告信息管理系统</h1>
            </div>
            <ul class="nav-menu">
                <?php foreach ($navItems as $key => [$href, $label]): ?>
                    <li><a href="<?php echo $href; ?>" class="<?php echo $active === $key ? 'active' : ''; ?>"><?php echo $label; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
