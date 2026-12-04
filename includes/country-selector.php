<?php
/**
 * DreamSheets - Country / Region Selector Component
 * Renders country dropdown with flag, name, currency, and search filter
 */

require_once __DIR__ . '/../config/countries.php';

$currCountry = getCurrentCountryData();
$allCountries = getAvailableCountries();
?>
<div class="locale-dropdown-wrapper">
  <!-- Trigger Button -->
  <button type="button" 
          id="countryDropdownTrigger" 
          class="locale-trigger-btn" 
          aria-haspopup="true" 
          aria-expanded="false" 
          aria-label="Select Country / Region (Current: <?php echo htmlspecialchars($currCountry['name']); ?>)">
    <span id="countryTriggerFlag" class="country-flag" aria-hidden="true"><?php echo $currCountry['flag']; ?></span>
    <span id="countryTriggerText" class="locale-text"><?php echo htmlspecialchars($currCountry['name']); ?></span>
    <span class="locale-caret" aria-hidden="true">
      <svg width="9" height="11" viewBox="0 0 10 14" fill="currentColor">
        <polygon points="5,0 9,5 1,5" />
        <polygon points="5,14 1,9 9,9" />
      </svg>
    </span>
  </button>

  <!-- Country Dropdown Popover -->
  <div id="countryPopover" class="locale-popover country-popover" role="dialog" aria-label="Select Country / Region">
    <div class="locale-popover-header">
      <span class="locale-popover-title">Select Country / Region</span>
    </div>

    <!-- Country Search Box -->
    <div class="country-search-box">
      <span class="country-search-icon" aria-hidden="true">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </span>
      <input type="text" 
             id="countrySearchInput" 
             class="country-search-input" 
             placeholder="Search country or currency..." 
             autocomplete="off">
    </div>

    <!-- Scrollable Country List -->
    <ul class="country-list" id="countryListOptions">
      <?php foreach ($allCountries as $code => $country): 
          $isActive = ($code === $currCountry['code']);
      ?>
        <li>
          <button type="button" 
                  class="country-item-btn <?php echo $isActive ? 'is-active' : ''; ?>"
                  data-code="<?php echo htmlspecialchars($country['code']); ?>"
                  data-name="<?php echo htmlspecialchars($country['name']); ?>"
                  data-flag="<?php echo htmlspecialchars($country['flag']); ?>"
                  data-currency="<?php echo htmlspecialchars($country['currency']); ?>"
                  data-symbol="<?php echo htmlspecialchars($country['symbol']); ?>"
                  data-rate="<?php echo htmlspecialchars((string)($country['rate'] ?? 1.0)); ?>"
                  data-market="<?php echo htmlspecialchars($country['market']); ?>">
            <div class="country-item-left">
              <span class="country-flag"><?php echo $country['flag']; ?></span>
              <span class="country-name"><?php echo htmlspecialchars($country['name']); ?></span>
            </div>
            <div style="text-align: right;">
              <span class="country-currency-badge">
                <?php echo htmlspecialchars($country['currency']); ?> (<?php echo trim($country['symbol']); ?>)
              </span>
              <?php if (!empty($country['rate_label']) && $country['code'] !== 'IN'): ?>
                <span style="display: block; font-size: 0.68rem; color: #888; margin-top: 2px;">
                  <?php echo htmlspecialchars($country['rate_label']); ?>
                </span>
              <?php endif; ?>
            </div>
          </button>
        </li>
      <?php endforeach; ?>
    </ul>
    <div id="countryNoResults" class="country-no-results" style="display: none;">
      No countries found matching your search.
    </div>
  </div>
</div>

<!-- Reusable Learn More Modal -->
<div id="localeLearnMoreModal" class="locale-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="localeModalTitle">
  <div class="locale-modal">
    <div class="locale-modal-header">
      <h3 id="localeModalTitle" class="locale-modal-title">Languages & Regions on DreamSheets</h3>
      <button type="button" class="locale-modal-close js-close-locale-modal" aria-label="Close modal">&times;</button>
    </div>
    <div class="locale-modal-body">
      <p>
        <strong>Multilingual Storefront:</strong> DreamSheets supports English and Indian regional language navigation previews (Hindi, Tamil, Telugu, Kannada, Malayalam, Bengali, and Marathi) across primary menus, headers, shopping bags, and customer portal actions.
      </p>
      <p>
        <strong>Master Catalog Data:</strong> Product technical specifications, fabric descriptions, and thread counts are maintained in English master catalog format to preserve manufacturer accuracy.
      </p>
      <p>
        <strong>International Delivery & Currency:</strong> Default pricing and domestic checkout are processed in Indian Rupees (INR - ₹). For international destinations, orders are routed through Shopify Markets multi-currency checkout when configured.
      </p>
    </div>
    <div class="locale-modal-footer">
      <button type="button" class="locale-modal-btn js-close-locale-modal">Got it</button>
    </div>
  </div>
</div>
