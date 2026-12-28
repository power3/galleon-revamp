<?php
	require_once('includes/theme.php');
	$bannerStr = pageBanner('Download', 'download');

	include_once('includes/application.php');
	include_once('includes/header.php');
?>
                    <table width="90%" border="0" cellspacing="0" cellpadding="0">
                      <tr>
                        <td valign="top"><p align="left" class="style5">Fitness  Equipment Owner’s Manual<br />
                          <br />
                        </p>
                          <table width="100%" border="0" cellspacing="0" cellpadding="10">
                            <tr>
                              <td bgcolor="#CCCCCC"><table width="100%" border="0" cellspacing="15" cellpadding="0">
                                <tr>
                                  <td><p align="left" class="style10">Equipment :</p>
                                    <p align="left">
                                      <select name="jumpMenu" id="jumpMenu" onchange="MM_jumpMenu('parent',this,0)">
                                        <option>Treadmills</option>
                                                                                                                                                        </select>
                                    </p></td>
                                  <td><p align="left" class="style10">Brand :</p>
                                    <p align="left">
                                      <select name="jumpMenu2" id="jumpMenu2" onchange="MM_jumpMenu('parent',this,0)">
                                        <option>BH Fitnes</option>
                                                                            </select>
                                    </p></td>
                                  <td><p align="left" class="style10">Model :</p>
                                    <p align="left">
                                      <select name="jumpMenu3" id="jumpMenu3" onchange="MM_jumpMenu('parent',this,0)">
                                        <option selected="selected">LK590 BH Fitness Treadmill Owner's Manual</option>
                                                                                                                                                                                              </select>
                                    </p></td>
                                </tr>
                              </table>                              </td>
                            </tr>
                          </table>
                          <p align="justify" class="style2">&nbsp;</p>
                          <table width="70%" border="0" align="center" cellpadding="0" cellspacing="0">
                            <tr>
                              <td><span class="style11"><img src="images/adobe_pdf_icon.png" width="69" height="69" /> LK590 BH Fitness Treadmill Owner's Manual</span></td>
                            </tr>
                          </table>
                          <p align="justify" class="style2"><span class="style6"><br />
                                                      </span></p>
                          <p align="justify" class="style9">&nbsp;</p>
                          <div align="justify"></div></td>
                      </tr>
                    </table>
<?php
	include_once('includes/footer.php');
?>
