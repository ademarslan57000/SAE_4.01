<link rel="stylesheet" type="text/css" href="public/css/s_crea_salle.css">

<div class="titrecontenu">Configuration salle</div>

<div class="contenu">
    <h3>Nom salle :
        <?= htmlspecialchars($_SESSION['nomSalle']) ?> (
        <?= $_SESSION['rangSalle'] ?> x
        <?= $_SESSION['colSalle'] ?>)
    </h3>

    <p>Cliquez sur les cases pour changer leur type :</p>
    <ul>
        <li><span style="color: #4CAF50; font-weight: bold;">Vert</span> : Place normale</li>
        <li><span style="color: #FF9800; font-weight: bold;">Orange</span> : Place PMR</li>
        <li><span style="color: #9E9E9E; font-weight: bold;">Gris</span> : Vide</li>
    </ul>

    <form id="gridForm" action="index.php?p=save_salle" method="post">
        <input type="hidden" name="grid" id="gridInput">

        <div style="overflow-x: auto; margin: 20px 0;">
            <table id="gridTable" style="border-collapse: separate; border-spacing: 3px; margin: 0 auto;">
                <tbody>
                    <?php for ($y = 0; $y < $_SESSION['rangSalle']; $y++): ?>
                        <tr>
                            <?php for ($x = 0; $x < $_SESSION['colSalle']; $x++): ?>
                                <td class="grid-cell" data-x="<?= $x ?>" data-y="<?= $y ?>" data-type="1"
                                    style="width: 40px; height: 40px; border: 2px solid #ddd; background-color: #4CAF50; cursor: pointer; text-align: center; vertical-align: middle; font-size: 10px; color: white;">
                                    R
                                    <?= $y + 1 ?><br>P
                                    <?= $x + 1 ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>

        <button type="submit">Enregistrer la salle</button>
    </form>

    <br><br><br>
    <center>
        <a href="index.php?p=nouvelle_crea_salle"><button type="button">Précédent</button></a>
        <a href="index.php?p=gest_salle"><button type="button">Annuler</button></a>
    </center>
</div>

<script>
    const typeColors = {
        0: '#9E9E9E', // Vide
        1: '#4CAF50', // Normale
        3: '#FF9800'  // PMR
    };

    const typeNames = {
        0: 'Vide',
        1: 'Normale',
        3: 'PMR'
    };

    document.querySelectorAll('.grid-cell').forEach(cell => {
        cell.addEventListener('click', function () {
            let currentType = parseInt(this.dataset.type);
            // Cycle: 0 -> 1 -> 3 -> 0
            if (currentType === 0) {
                currentType = 1;
            } else if (currentType === 1) {
                currentType = 3;
            } else {
                currentType = 0;
            }
            this.dataset.type = currentType;
            this.style.backgroundColor = typeColors[currentType];
            this.title = typeNames[currentType];
        });
    });

    document.getElementById('gridForm').addEventListener('submit', function (e) {
        const grid = [];
        const rows = document.querySelectorAll('#gridTable tbody tr');

        rows.forEach(row => {
            const rowData = [];
            const cells = row.querySelectorAll('.grid-cell');
            cells.forEach(cell => {
                rowData.push(parseInt(cell.dataset.type));
            });
            grid.push(rowData);
        });

        document.getElementById('gridInput').value = JSON.stringify(grid);
    });
</script>