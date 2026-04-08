<?php

//error_reporting(E_ALL); 
//ini_set('display_errors', '1');

session_start();

$memberID = $_SESSION['memberID'];
$powerkey = $_SESSION['powerkey'];


require_once '/website/os/Mobile-Detect-2.8.34/Mobile_Detect.php';
$detect = new Mobile_Detect;


//載入公用函數
@include_once '/website/include/pub_function.php';


$administrator = getlang("管理員");

//檢查是否為管理員及進階會員
$super_admin = "N";
$super_advanced = "N";
$mem_row = getkeyvalue2('memberinfo','member',"member_no = '$memberID'",'admin,advanced,checked,luck,admin_readonly,advanced_readonly,salary');
$super_admin = $mem_row['admin'];
$super_advanced = $mem_row['advanced'];
$super_checked = $mem_row['checked'];
$super_luck = $mem_row['luck'];
$admin_readonly = $mem_row['admin_readonly'];
$advanced_readonly = $mem_row['advanced_readonly'];
$supper_salary = $mem_row['salary'];

if ($supper_salary=="Y") {
	if (($powerkey=="A") || ($super_admin=="Y") || ($super_advanced=="Y")) {
		if ($powerkey=="A") {
			$show_admin = "Master";
		} else if ($super_admin=="Y") {
			$show_admin = $administrator;
		} else if ($super_advanced=="Y") {
			$show_admin = "VIP";
		}
	} else {
		$show_admin = "SVIP";
	}
} else {
	echo"<script>alert('Sorry, 您沒有執行「團隊薪資管理」的權限!');parent.window.location.replace('/');</script>";
}



$fm = $_GET['fm'];

$mess_title = $title;




$show_advance_button = "";


$show_advance_button.=<<<EOT
<div class="text-center p-2">
EOT;

$advance_button = "";
$advance_button = array();

if ($setlimit <> true) {

/*
	$button_img = "/smarty/templates/eshop/$templates/$skin/pub_images/admin_TeamSalary.png";

	$advance_button[] = "<a $show_limit_disable class=\"link\" href=\"/?ch=employee_salary&fm=teamsalary\" title=\"基本薪資\" target=\"_top\"><div class=\"qbtn inline\"><img src=\"$button_img\"><br>基本薪資</div></a>";

	$advance_button[] = "<a $show_limit_disable class=\"link\" href=\"/?ch=employee_bracket&fm=teamsalary\" title=\"勞健保級距\" target=\"_top\"><div class=\"qbtn inline\"><img src=\"$button_img\"><br>勞健保級距</div></a>";

	$advance_button[] = "<a $show_limit_disable class=\"link\" href=\"/?ch=salary_expenses&fm=teamsalary\" title=\"薪資費用\" target=\"_top\"><div class=\"qbtn inline\"><img src=\"$button_img\"><br>薪資費用</div></a>";

	$advance_button[] = "<a $show_limit_disable class=\"link\" href=\"/?ch=salary_adjustment&fm=teamsalary\" title=\"薪資調整\" target=\"_top\"><div class=\"qbtn inline\"><img src=\"$button_img\"><br>薪資調整</div></a>";

	$advance_button[] = "<a $show_limit_disable class=\"link\" href=\"/?ch=salary_sheet&fm=teamsalary\" title=\"薪資表冊\" target=\"_top\"><div class=\"qbtn inline\"><img src=\"$button_img\"><br>薪資表冊</div></a>";

	$advance_button[] = "<a $show_limit_disable class=\"link\" href=\"/?ch=salary_construction_inquiry&fm=teamsalary\" title=\"工地薪資拆分\" target=\"_top\"><div class=\"qbtn inline\"><img src=\"$button_img\"><br>工地薪資拆分</div></a>";

	$advance_button[] = "<a $show_limit_disable class=\"link\" href=\"/?ch=salary_construction_inquiry2&fm=teamsalary\" title=\"查詢工地薪資\" target=\"_top\"><div class=\"qbtn inline\"><img src=\"$button_img\"><br>查詢工地薪資</div></a>";

	
	//if ($powerkey=="A") {


	//}

*/

//	$advance_button[] = "<div class=\"w-100 p-2\"></div>";


	$button_img = "/smarty/templates/eshop/$templates/$skin/pub_images/MDB.png";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=billing_method&t=請款方式&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>請款方式</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=billing_percentage&t=請款占比％&fm=items',640,'96%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>請款占比％</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=contract_stamp_type&t=合約章類型&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>合約章類型</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=units_per_floor&t=每層單位&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>每層單位</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1 text-nowrap\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=billing_month&t=價計/收付款月&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>價計/收付款月</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1 text-nowrap\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=billing_date&t=價計/收付款日&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>價計/收付款日</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1 text-nowrap\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=payment_days&t=收付款天數&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>收付款天數</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1 text-nowrap\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=bank_name&t=銀行名稱&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>銀行名稱</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1 text-nowrap\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=payment_method&t=收/付款方式&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>收/付款方式</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1 text-nowrap\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=price_base_date&t=計價基準日&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>計價基準日</button>";

	$advance_button[] = "<button type=\"button\" class=\"btn btn-light p-2 m-1 text-nowrap\" onclick=\"parent.openfancybox_edit('/index.php?pro_id=period_number&t=期數&fm=items',640,'90%','');\" style=\"width:120px;\"><img src=\"$button_img\"><br>期數</button>";

}

$amt = sizeof($advance_button);
for ( $i = 0; $i < $amt; $i++ ) {
$show_advance_button.=<<<EOT
	$advance_button[$i]
EOT;
}
	
$show_advance_button.=<<<EOT
</div>
EOT;


$mess_title = "基本資料管理";


$show_view=<<<EOT
<div class="w-100 m-auto p-1 mb-5 bg-white">
	<div style="width:auto;padding: 5px;">
		<div class="inline float-start me-1 mb-2">$left_menu</div>
		<a role="button" class="btn btn-light px-2 py-1 float-start inline me-3 mb-2" href="javascript:void(0);" onClick="parent.history.back();"><i class="bi bi-chevron-left"></i>&nbsp;回上頁</a>
		<a role="button" class="btn btn-light p-1" href="/">回首頁</a>$mess_title
	</div>
	<div class="w-100 p-3 text-center">
		<div class="size20 weight pb-5">$mess_title</div>
		$show_advance_button
	</div>
</div>
EOT;

?>