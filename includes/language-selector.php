<?php
/**
 * DreamSheets - Language Selector Dropdown Component
 * Renders trigger button & popover matching reference screenshot
 */

require_once __DIR__ . '/../config/locales.php';

$currLang = getCurrentLanguageData();
$allLangs = getAvailableLanguages();
?>
<div class="locale-dropdown-wrapper">
  <!-- Trigger Button: Minimalist Standalone Globe Icon (No Text, No Arrow) -->
  <button type="button" 
          id="langDropdownTrigger" 
          class="action-btn locale-trigger-btn" 
          aria-haspopup="true" 
          aria-expanded="false" 
          aria-label="Select Language (Current: <?php echo htmlspecialchars($currLang['name']); ?>)"
          title="Language: <?php echo htmlspecialchars($currLang['name']); ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="2" y1="12" x2="22" y2="12"></line>
      <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
    </svg>
  </button>

  <!-- Language Dropdown Popover -->
  <div id="langPopover" class="locale-popover" role="dialog" aria-label="Change Language">
    <div class="locale-popover-header">
      <span class="locale-popover-title">Change Language</span>
      <a href="#learn-more" id="langLearnMoreBtn" class="locale-learn-more-link">Learn more</a>
    </div>

    <ul class="locale-radio-list">
      <?php 
      $first = true;
      foreach ($allLangs as $code => $lang): 
          $isSelected = ($code === $currLang['code']);
          $dividerClass = ($code === 'en') ? 'divider-after' : '';
      ?>
        <li class="locale-radio-item <?php echo $dividerClass; ?>">
          <label class="locale-radio-label <?php echo $isSelected ? 'is-selected' : ''; ?>">
            <input type="radio" 
                   name="store_language" 
                   value="<?php echo htmlspecialchars($code); ?>" 
                   data-name="<?php echo htmlspecialchars($lang['name']); ?>"
                   <?php echo $isSelected ? 'checked' : ''; ?>>
            <span class="locale-radio-text">
              <?php echo htmlspecialchars($lang['native']); ?> - <?php echo htmlspecialchars($lang['short']); ?>
            </span>
          </label>
        </li>
      <?php 
      endforeach; 
      ?>
    </ul>
  </div>
</div>
