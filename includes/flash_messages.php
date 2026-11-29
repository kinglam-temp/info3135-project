<?php
const FLASH = 'FLASH_MESSAGES';
const FLASH_ERROR = 'danger';
const FLASH_WARNING = 'warning';
const FLASH_INFO = 'info';
const FLASH_SUCCESS = 'success';

function set_flash_message(string $name, string $message, string $type): void {
    if (isset($_SESSION[FLASH][$name])) {
        unset($_SESSION[FLASH][$name]);
    }
   $_SESSION[FLASH][$name] = ['message' => $message, 'type' => $type];
}

function format_flash_message(array $flash_message): string
{   
    $allowed_types = [
    FLASH_ERROR,
    FLASH_WARNING,
    FLASH_INFO,
    FLASH_SUCCESS
    ];
    if (!in_array($flash_message['type'], $allowed_types, true)) {
        $flash_message['type'] = FLASH_ERROR;
    }
    return sprintf('<div class="alert alert-%s alert-dismissible fade show mb-3" role="alert">
        %s
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>',
        $flash_message['type'],
        htmlspecialchars($flash_message['message'], ENT_QUOTES, 'UTF-8')
    );
}

function display_flash_message(string $name): void {
   if (!isset($_SESSION[FLASH][$name])) {
      return;
   }
   $flash_message = $_SESSION[FLASH][$name];
   unset($_SESSION[FLASH][$name]);
   echo format_flash_message($flash_message);
}

function display_all_flash_messages(): void
{
    if (!isset($_SESSION[FLASH])) {
        return;
    }
    $flash_messages = $_SESSION[FLASH];
    unset($_SESSION[FLASH]);
    foreach ($flash_messages as $flash_message) {
        echo format_flash_message($flash_message);
    }
}
?>