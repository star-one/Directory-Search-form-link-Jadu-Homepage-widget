<?php
    require_once 'JaduConstants.php';
    require_once 'directoryBuilder/JaduDirectories.php';
    require_once 'directoryBuilder/JaduDirectoryCategoryTree.php';
    require_once 'directoryBuilder/JaduDirectoryEntries.php';
    require_once 'egov/JaduCL.php';
    require_once 'library/JaduStringFunctions.php';

    $directoryWidgetTitle = '%TITLE%';
    $directoryWidgetContent = '%DESCRIPTION%';
	$resultsText = '%RESULTSTEXT%';
	$noResults = '%NORESULTS%';
    $directoryID = '%DIRECTORYID%';
	$formURL = '%FORMURL%';
    $allowSkip = '%ALLOWSKIP%';

    $keywords = isset($_REQUEST['keywords'])
                ? $_REQUEST['keywords']
                : '';

	// This is not the best way to do this. Do it better later
    $val0 = isset($_REQUEST['title'])
                ? $_REQUEST['title']
                : '';
    $val1 = isset($_REQUEST['val1'])
                ? $_REQUEST['val1']
                : '';
    $val2 = isset($_REQUEST['val2'])
                ? $_REQUEST['val2']
                : '';
    $val3 = isset($_REQUEST['val3'])
                ? $_REQUEST['val3']
                : '';
    $val4 = isset($_REQUEST['val4'])
                ? $_REQUEST['val4']
                : '';
				
	if($val0) { $theQuerystring .= "&val1=" . urlencode($val0); }
	if($val1) { $theQuerystring .= "&val2=" . urlencode($val1); }
	if($val2) { $theQuerystring .= "&val3=" . urlencode($val2); }
	if($val3) { $theQuerystring .= "&val4=" . urlencode($val3); }
	if($val4) { $theQuerystring .= "&val5=" . urlencode($val4); }

	if(!$keywords)
	{
?>
<div class="widget--directory-search">
<?php
    if ($directoryWidgetTitle != '' && $directoryWidgetTitle != '%TITLE'.'%') {
?>
    <h2 class="widget__heading widget__heading--standout"><?php print encodeHtml($directoryWidgetTitle); ?></h2>
<?php
    }
?>
    <form method="post" action=".?<?=$theQuerystring;?>" class="form form--directory-search">
<?php
     if ($directoryWidgetContent != '' && $directoryWidgetContent != '%DESCRIPTION'.'%') {
?>
    <p class="widget__text"><?php print $directoryWidgetContent; ?></p>
<?php
    }
?>
       <input type="hidden" value="<?php print $directoryID; ?>" name="directoryID">
        <input type="hidden" value="Search" name="search">

        <div class="form__control form__control--append">
            <div class="form__control__append-group">
                <input id="keyword_directory<?php print $directoryID;?>" type="text" class="form__field" placeholder="Search by keyword…" name="keywords">
                <button type="submit" class="button button--centered" name="submit">Search</button>
            </div>
        </div>
    </form>
</div>
<?php
        if ($allowSkip == "yes")
        {
            ?>
            <footer class="form__footer"><div class="form__actions"><div class="form__action form__action--primary"><a href="<?php echo $formURL . '?' . $theQuerystring . "&title= "; ?>" class="button button--primary">Skip</a></div></div></footer>
            <?php
        }

	}
	else
	{
    require_once 'utilities/JaduStatus.php';
    require_once 'JaduStyles.php';
    require_once 'JaduImages.php';
    require_once 'directoryBuilder/JaduDirectories.php';
    require_once 'directoryBuilder/JaduDirectoryCategoryInformation.php';
    require_once 'directoryBuilder/JaduDirectorySettings.php';
    require_once 'directoryBuilder/JaduDirectoryFields.php';
    require_once 'directoryBuilder/JaduDirectoryFieldTypes.php';
    require_once 'utilities/JaduGoogleMaps.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/site/custom_scripts/searchDirectoryEntryByPostcodeSJG.php';

    $offset = (isset($_REQUEST['offset']) && is_numeric($_REQUEST['offset']))
               ? $_REQUEST['offset'] : 0;

    $numRows = 50;
    $showPrevious = false;
    $showNext = false;
    $records = [];
    $queryString = 'directoryID=' . $directoryID .
                   '&categoryID=' . $categoryID .
                   '&keywords=' . $keywords .
                   '&categoryInfoID=' . $categoryInfoID .
                   '&search=true';

    $directory = getDirectory($directoryID, true);
    if ($directory->id < 1) {
        header('Location: ' . buildDirectoryCategoryURL());
        exit;
    }


    $categoryInfo = new DirectoryCategoryInformation();

    if ($categoryInfoID != '-1') {
        $categoryInfo = getDirectoryCategoryInformation($categoryInfoID);
    } elseif ($categoryID != '-1') {
        $tmpCat = getDirectoryCategory($categoryID);
        if ($tmpCat->parentID == -1) {
            $categoryInfo = getDirectoryCategoryInformationForCategory($tmpCat->id);
        }
    }

    $topLevelCategories = getDirectoryCategories(-1, $directory->id);

    $directorySettings = getAllDirectorySettings($directory->id, $group = 'General');

    $showMap = false;
    $mapFieldIDs = [];
    foreach ($directorySettings as $setting) {
        if ($setting->name == 'Show search results on map' && $setting->value == 1) {
            $showMap = true;
        }

        $directoryFields = getAllDirectoryFields($directory->id);
        foreach ($directoryFields as $field) {
            $directoryFieldType = getDirectoryFieldType($field->fieldTypeID);
            if ($directoryFieldType->name == 'Google Map') {
                $mapFieldIDs[] = $field->id;
            }
        }
    }

	$categoryID = -1;
    $records = searchDirectoryEntryValues($directory->id, $categoryID, $keywords, true, $offset, $numRows);
	
    if (sizeof(searchDirectoryEntryValues($directory->id, $categoryID, $keywords, true, $offset + $numRows, $numRows))) {
        $showNext = true;
    }

    if ($offset > 0) {
        $showPrevious = true;
    }

    if (!empty($records)) {
        ?>
                <h2>Search results</h2>
<?php
     if ($resultsText != '' && $resultsText != '%RESULTSTEXT'.'%') {
?>
    <p class="lead"><?php print $resultsText; ?></p>
<?php
    }
	else
	{
?>
                <p class="lead">The following matches were found - select your chosen entry to proceed.</p>
<?php
	}
?>
                <ul class="list list--rich">
<?php
        // It's not efficient doing this twice, like this - it'd be more efficient to have one
        // loop which builds the entries for both the results and the google maps code (if applicable)
        // into the one array. I'll make it more efficient later. Hopefully.

        $theRecords = [];
        $i = 0;
		// This is not the best way to do this. Do it better later
        foreach ($records as $record) {
            $recordValues = getAllDirectoryEntryValues($record->id);
            $theRecords[$i]['name'] = '<li class="list__item"><a href="' . $formURL . '?title=' . urlencode($record->title) . $theQuerystring;
            $theRecords[$i]['name'] .= '">' . $record->title . '</a>';
            ++$i;
        }

        function array_sort_by_column(&$arr, $col, $dir = SORT_ASC)
        {
            $sort_col = [];
            foreach ($arr as $key => $row) {
                $sort_col[$key] = $row[$col];
            }

            array_multisort($sort_col, $dir, $arr);
        }

        array_sort_by_column($theRecords, 'entryDistance');

        for ($ii = 0; $ii < $i; ++$ii) {
            echo $theRecords[$ii]['name'] . "\r\n";
        } ?>
                </ul>
                <div class="form__actions"><div class="form__action form__action--secondary"><button class="button button--secondary" onclick="history.back()">Previous</button></div></div>
<?php

        if ($showPrevious || $showNext) {
            if (!$showPrevious) {
                $paginationModiferClass = ' list--pagination-first-page';
            } elseif (!$showNext) {
                $paginationModiferClass = ' list--pagination-last-page';
            } ?>
                <ul class="list list--pagination<?php echo $paginationModiferClass; ?>">
<?php
            if ($showPrevious) {
                ?>
                    <li class="list__item list__item--first">
                        <a class="list__link" href="<?php echo getSiteRootURL(); ?>/site/scripts/directory_search.php?<?php echo encodeHtml($queryString); ?>&offset=<?php echo (int) $offset - $numRows; ?>">
                            <div class="icon icon-arrow icon-arrow--left" data-grunticon-embed></div>
                            <strong class="list__link-action">Previous<span class="visually-hidden"> page</span></strong>
                        </a>
                    </li>
<?php
            }
            if ($showNext) {
                ?>
                    <li class="list__item list__item--last">
                        <a class="list__link" href="<?php echo getSiteRootURL(); ?>/site/scripts/directory_search.php?<?php echo encodeHtml($queryString); ?>&offset=<?php echo (int) $offset + $numRows; ?>">
                            <div class="icon icon-arrow icon-arrow--right" data-grunticon-embed></div>
                            <strong class="list__link-action">Next<span class="visually-hidden"> page</span></strong>
                        </a>
                    </li>
<?php
            } ?>
                </ul>
<?php
        } ?>
<?php
    }
	else
	{
     if ($noResults != '' && $noResults != '%NORESULTS'.'%') {
?>
    <p class="lead"><?php print $noResults; ?></p>
<?php
    }
	else
	{
?>
		<p>Sorry, there was nothing found for <?= $keywords; ?> - try again?</p>
<?php
	}
?>
        <div class="lead"><div class="form__action form__action--secondary"><button class="button button--secondary" onclick="history.back()">Previous</button></div></div>
        <?php
	}
?>
<?php
	}
?>
