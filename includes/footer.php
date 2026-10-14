<!-- Bouton aide flottant -->
<button id="helpButton" class="help-floating-btn" title="Aide">
    <i class="fa-solid fa-circle-info"></i>
</button>

<!-- Modale d'aide -->
<div id="helpModal" class="help-modal">
    <div class="help-modal-content">
        <div class="help-modal-header">
            <h3><i class="fa-solid fa-circle-question"></i> Aide contextuelle</h3>
            <button type="button" id="closeHelpModal" class="help-close">&times;</button>
        </div>
        <div class="help-modal-body">
            <p>Chargement...</p>
        </div>
    </div>
</div>

<style>
.help-floating-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background-color: #10b981;
    color: white;
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 24px;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    z-index: 1000;
    transition: 0.2s;
}
.help-floating-btn:hover {
    background-color: #059669;
    transform: scale(1.05);
}
.help-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    z-index: 1001;
    align-items: center;
    justify-content: center;
}
.help-modal-content {
    background-color: white;
    border-radius: 15px;
    width: 450px;
    max-width: 90%;
    box-shadow: 0 5px 20px rgba(0,0,0,0.3);
    animation: fadeIn 0.2s;
}
.help-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    border-bottom: 1px solid #e2e8f0;
}
.help-modal-header h3 {
    margin: 0;
    color: #2b3674;
}
.help-close {
    background: none;
    border: none;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: #a3aed1;
    padding: 0;
    line-height: 1;
}
.help-close:hover {
    color: #ef4444;
}
.help-modal-body {
    padding: 20px;
    max-height: 60vh;
    overflow-y: auto;
}
.help-modal-body ul {
    list-style: none;
    padding-left: 0;
}
.help-modal-body li {
    margin-bottom: 12px;
    font-size: 0.9rem;
    color: #4a5568;
}
@keyframes fadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}
</style>

<script src="assets/js/aide.js"></script>