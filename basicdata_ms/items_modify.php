<?php

//載入公用函數
@include_once '/website/include/pub_function.php';

@include_once("/website/class/".$site_db."_info_class.php");

// 使用xajax
@include_once '/website/xajax/xajax_core/xajax.inc.php';
$xajax = new xajax();

$xajax->registerFunction("processform");

function processform($aFormValues){

	$objResponse = new xajaxResponse();
	
	//先檢查是否為空白
	
	$auto_seq			= trim($aFormValues['auto_seq']);
	$caption			= trim($aFormValues['caption']);
	$orderby			= trim($aFormValues['orderby']);
	$pro_id				= trim($aFormValues['pro_id']);
		
	if ($caption == "")	{
		$objResponse->script("jAlert('警示', '項目名稱不可空白!', 'red', '', 2000);");
		return $objResponse;
		exit;
	}
	
	//再檢查是否重複
	$mDB = "";
	$mDB = new MywebDB();
	
	
	//檢查名稱是否重複
	$Qry="select auto_seq from items where pro_id = '$pro_id' and caption = '$caption'";
	$mDB->query($Qry);
	if ($mDB->rowCount() > 0) {
		//已找到符合資料
		$row=$mDB->fetchRow(2);
		$seq = $row['auto_seq'];
		if ($seq<>$auto_seq) {
			$mDB->remove();
			$objResponse->script("jAlert('警示', '項目名稱已重複，請重新輸入另一個新的!', 'red', '', 2000);");
			return $objResponse;
			exit;
		}
	}
	

	//存入實體資料庫中
	$Qry = "UPDATE items SET caption = '$caption',orderby = '$orderby' WHERE auto_seq = '$auto_seq'";
	$mDB->query($Qry);
	
	//進行排序作業
	
	$mDB2 = "";
	$mDB2 = new MywebDB();
	
	$Qry = "select auto_seq from items where pro_id ='$pro_id' order by orderby";
	$mDB->query($Qry);
	if ($mDB->rowCount() > 0) {
		$i = 0;
		while ($row=$mDB->fetchRow(2)) {
			$i++;
			$auto_seq = $row['auto_seq'];
			$Qry2 = "UPDATE items set orderby = '$i' where auto_seq = '$auto_seq'";
			$mDB2->query($Qry2);
		}
	}

	$mDB2->remove();
	$mDB->remove();
	
	$objResponse->script("myDraw();");
//	$objResponse->script("art.dialog.tips('已存檔!',1);");
	$objResponse->script("parent.$.fancybox.close();");
	
	return $objResponse;
}

$xajax->processRequest();

$auto_seq = $_GET['auto_seq'];

//讀取資料
$mDB = "";
$mDB=new MywebDB();
$Qry="select * from items where auto_seq = '$auto_seq'";
$mDB->query($Qry);
if ($mDB->rowCount() > 0) {
    //已找到符合資料
	$row=$mDB->fetchRow(2);
	$caption = $row['caption'];
	$orderby = $row['orderby'];
	$pro_id = $row['pro_id'];

	$show_title = "資料修改(&nbsp; Seq:$auto_seq &nbsp;)";
}
$mDB->remove();

$show_center=<<<EOT
<style type="text/css">

.card_full {
	width:100%;
	height:100vh;
}

#full {
	width: 100%;
	height: 100%;
}

#info_container {
	width: 100% !Important;
	margin: 10px auto !Important;
}

</style>
<div class="card card_full">
	<div id="full" class="card-body data-overlayscrollbars-initialize">
		<div id="info_container">
			<form method="post" id="modifyForm" name="modifyForm" enctype="multipart/form-data" action="javascript:void(null);">
			<div style="width:auto;margin: 0;padding:0;">
				<div class="field_container3 px-5 mb-2">
					<div>
						<div class="pb-1 size14 weight">項目名稱:</div> 
						<div>
							<input type="text" class="inputtext" id="caption" name="caption" size="50" maxlength="160" value="$caption" style="width:100%;"/>
						</div> 
					</div>
					<div class="mt-2">
						<div class="pb-1 size14 weight inline">排序:</div> 
						<div class="inline">
							<input type="text" class="inputtext" id="orderby" name="orderby" size="10" style="width:60px;" value="$orderby"/>
						</div> 
					</div>
				</div>
				<div class="form_btn_div px-5">
					<input type="hidden" name="auto_seq" value="$auto_seq" />
					<input type="hidden" name="pro_id" value="$pro_id" />
					<button id="save" class="btn btn-primary" type="button" onclick="CheckValue(this.form);" style="padding: 10px;margin-right: 10px;"><i class="bi bi-check-lg green"></i>&nbsp;&nbsp;存檔</button>
					<button class="btn btn-danger" type="button" onclick="parent.$.fancybox.close();" style="padding: 10px;"><i class="bi bi-power"></i>&nbsp;&nbsp;關閉</button>
				</div>
			</div>
			</form>
		</div>
	</div>
</div>
<script type="text/javascript">

function CheckValue(thisform) {
	xajax_processform(xajax.getFormValues('modifyForm'));
	thisform.submit();
}

var myDraw = function(){
	var oTable;
	oTable = parent.$('#db_table').dataTable();
	oTable.fnDraw(false);
}

$(document).ready(async function() {
	//等待其他資源載入完成，此方式適用大部份瀏覽器
	await new Promise(resolve => setTimeout(resolve, 100));
	$('#caption').focus();
});


// 取得表單和預設按鈕
const form = document.getElementById('modifyForm');
const defaultButton = document.getElementById('save');

// 監聽表單的提交事件
form.addEventListener('submit', function(event) {
    event.preventDefault(); // 防止表單的默認提交行為

    // 執行按鈕的預設操作
    defaultButton.click();
});

// 或者，監聽整個窗口的「Enter」鍵按下事件
window.addEventListener('keydown', function(event) {
    // 確認是否按下了「Enter」鍵
    if (event.key === 'Enter') {
        event.preventDefault(); // 防止表單的默認提交行為

        // 執行按鈕的預設操作
        defaultButton.click();
    }
});

</script>

EOT;

?>