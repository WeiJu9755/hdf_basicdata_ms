<?php

session_start();

$memberID = $_SESSION['memberID'];
$powerkey = $_SESSION['powerkey'];


//載入公用函數
@include_once '/website/include/pub_function.php';

@include_once("/website/class/".$site_db."_info_class.php");


$m_location		= "/website/smarty/templates/".$site_db."/".$templates;
$m_pub_modal	= "/website/smarty/templates/".$site_db."/pub_modal";

$sid = "";
if (isset($_GET['sid']))
	$sid = $_GET['sid'];


//程式分類
$ch = empty($_GET['ch']) ? 'default' : $_GET['ch'];
switch($ch) {
	case 'billing_method':
		$title = "請款方式";
		$sid = "view01";
		$modal = $m_location."/sub_modal/project/func07/basicdata_ms/billing_method.php";
		include $modal;
		$smarty->assign('show_center',$show_center);
		$smarty->assign('xajax_javascript', $xajax->getJavascript('/xajax/'));
		break;
	case 'billing_method_add':
		$title = "請款方式add";
		$sid = "view01";
		$modal = $m_location."/sub_modal/project/func07/basicdata_ms/items_add.php";
		include $modal;
		$smarty->assign('show_center',$show_center);
		$smarty->assign('xajax_javascript', $xajax->getJavascript('/xajax/'));
		break;
	case 'billing_method_edit':
		$title = "類別修改";
		$sid = "view01";
		$modal = $m_location."/sub_modal/project/func07/basicdata_ms/items_modify.php";
		include $modal;
		$smarty->assign('show_center',$show_center);
		$smarty->assign('xajax_javascript', $xajax->getJavascript('/xajax/'));
		break;
	case 'holiday_import':
		$title = "匯入國定假日";
		$sid = "view01";
		$modal = $m_location."/sub_modal/project/func07/basicdata_ms/holiday_import.php";
		include $modal;
		$smarty->assign('show_center',$show_center);
		break;
	default:
		if (empty($sid))
			$sid = "mbpjitem";
		$modal = $m_location."/sub_modal/project/func07/basicdata_ms/BasicDataItem.php";
		include $modal;
		break;
};

?>