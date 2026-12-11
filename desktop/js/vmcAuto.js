/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

function updateVmcTypeVisibility(type) {
  const cmdVmcOff = document.querySelector('.customCmdVmcOff');
  const onTimer = document.querySelector('.customOnTimer');
  if (cmdVmcOff) cmdVmcOff.style.display = type === 'cmdOnOff' ? '' : 'none';
  if (onTimer) onTimer.style.display = type === 'timer' ? '' : 'none';
}

document.getElementById('div_pageContainer').addEventListener('change', function(event) {
  if (event.target.matches('.eqLogicAttr[data-l1key="configuration"][data-l2key="typeVmc"]')) {
    updateVmcTypeVisibility(event.target.value);
  }
});

document.getElementById('div_pageContainer').addEventListener('click', function(event) {
  const button = event.target.closest('.listCmdInfo, .listCmdAction');
  if (!button) return;

  const input = button.closest('.input-group')?.querySelector('.eqLogicAttr[data-l1key="configuration"]');
  if (!input) return;

  let filter = { type: 'info' };
  if (button.classList.contains('listCmdAction')) {
    filter = { type: 'action' };
  } else if (button.closest('#vmcStateInputGroup')) {
    filter = { type: 'info', subType: 'binary' };
  }

  jeedom.cmd.getSelectModal({ cmd: filter }, function(result) {
    if (result && result.human) input.jeeValue(result.human);
  });
});

function printEqLogic() {
  const typeVmc = document.querySelector('.eqLogicAttr[data-l1key="configuration"][data-l2key="typeVmc"]');
  if (typeVmc) updateVmcTypeVisibility(typeVmc.value);
}

function addCmdToTable(_cmd) {
  const tableBody = document.querySelector('#table_cmd tbody');
  if (!tableBody) return;

  _cmd = _cmd || { configuration: {} };
  _cmd.configuration = _cmd.configuration || {};

  const row = document.createElement('tr');
  row.classList.add('cmd');
  row.setAttribute('data-cmd_id', init(_cmd.id));

  let actions = '';
  if (is_numeric(_cmd.id)) {
    actions += '<a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> ';
    actions += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a>';
  }

  row.innerHTML = '<td class="hidden-xs"><span class="cmdAttr" data-l1key="id"></span></td>'
    + '<td><div class="input-group">'
    + '<input class="cmdAttr form-control input-sm roundedLeft" data-l1key="name" placeholder="{{Nom de la commande}}">'
    + '<span class="input-group-btn"><a class="cmdAction btn btn-sm btn-default" data-l1key="chooseIcon" title="{{Choisir une icône}}"><i class="fas fa-icons"></i></a></span>'
    + '<span class="cmdAttr input-group-addon roundedRight" data-l1key="display" data-l2key="icon" style="font-size:19px;padding:0 5px 0 0!important;"></span>'
    + '</div></td>'
    + '<td><label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>{{Afficher}}</label> '
    + '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>{{Historiser}}</label>'
    + '<div style="margin-top:7px;"></div></td>'
    + '<td><span class="cmdAttr" data-l1key="htmlstate"></span></td>'
    + '<td>' + actions + '</td>';

  tableBody.appendChild(row);
  row.setJeeValues(_cmd, '.cmdAttr');
}
