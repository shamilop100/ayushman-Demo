from .notes import modal_notes_view
from .urls import php_path

urlpatterns = [
    php_path('modal_notes_view.php', modal_notes_view),
]
