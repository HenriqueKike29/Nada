document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form').forEach(function (form) {
        if (form.dataset.confirmBound === 'true') {
            return;
        }

        if (form.hasAttribute('onsubmit')) {
            return;
        }

        const action = (form.getAttribute('action') || '').toLowerCase();
        const shouldConfirm = /eliminar|delete/.test(action) || form.dataset.confirm;

        if (!shouldConfirm) {
            return;
        }

        form.dataset.confirmBound = 'true';

        form.addEventListener('submit', function (event) {
            const message = form.dataset.confirm || 'Tem a certeza que pretende eliminar este registo? Esta ação não pode ser anulada.';
            if (!window.confirm(message)) {
                event.preventDefault();
                return false;
            }
        });
    });
});

const reg1 = document.getElementById("reg1")
const reg2 = document.getElementById("reg2")
const reg3 = document.getElementById("reg3")
const curativos_s = document.getElementById("curativos_selecionados")
const infantarios_s = document.getElementById("infantarios_selecionados")
const salvamentos_s = document.getElementById("salvamentos_selecionados")
const cc = document.getElementById("caixac")
const ci = document.getElementById("caixai")
const cs = document.getElementById("caixas")
const curativoId = document.getElementById("curativo-id")
const curativoGenero = document.getElementById("curativo-genero")
const curativoIdade = document.getElementById("curativo-idade")
const curativoResumo = document.getElementById("curativo-resumo")
const curativoHora = document.getElementById("curativo-hora")
const infantarioId = document.getElementById("infantario-id")
const infantarioNome = document.getElementById("infantario-nome")
const infantarioCriancas = document.getElementById("infantario-criancas")
const infantarioEducadores = document.getElementById("infantario-educadores")
const infantarioFrequencia = document.getElementById("frequencia-infantario")
const infantarioPeriodo = document.getElementById("infantario-periodo")
const salvamentoId = document.getElementById("salvamento-id")
const salvamentoGenero = document.getElementById("salvamento-genero")
const salvamentoIdade = document.getElementById("salvamento-idade")
const salvamentoHora = document.getElementById("salvamento-hora")
const salvamentoDescricao = document.getElementById("salvamento-descricao")
const curativoPraia = document.getElementById("praia-curativo")
const infantarioPraia = document.getElementById("praia-infantario")
const salvamentoPraia = document.getElementById("praia-salvamento")
const index = document.getElementById("caixa_info")
const ut_id = document.getElementById("ut_id")
const ut_nome = document.getElementById("ut_nome")
const ut_cur = document.getElementById("ut_cur")
const ut_inf = document.getElementById("ut_inf")
const ut_sal = document.getElementById("ut_sal")
const ut_tot = document.getElementById("ut_tot")
const butao_material = document.getElementById("butao_material")

let lista_material = []
let lista_quantidade = []

let cont=0;
function listas() {
    const select_material = document.getElementById("material-curativo")
    const input_quantidade = document.getElementById("material_quantidade")
    const corpoTabela = document.getElementById("lista_materiais_corpo")
    const totalContador = document.getElementById("total_contador")

    if (select_material.reportValidity() && input_quantidade.reportValidity()) { 
        const nome = select_material.value.trim()
        const qtd = input_quantidade.value.trim()
        lista_material.push(nome)
        lista_quantidade.push(qtd)

        if (qtd != ""){
            document.getElementById("lista_materiais_json").value = JSON.stringify(lista_material)
            document.getElementById("lista_quantidades_json").value = JSON.stringify(lista_quantidade)

            const tr = document.createElement("tr")
            tr.innerHTML = `
                <input type="hidden" name="material_${cont}" value="${nome}">
                <input type="hidden" name="quantidade_${cont}" value="${qtd}">
                <td>${nome} (Qtd: ${qtd})</td>
                <td class="text-end">
                    <button type="button" class="btn-admin btn-admin-sm">Eliminar</button>
                </td>
            `
            cont+=1
            tr.querySelector("button").addEventListener("click", function() {
                const index = Array.from(corpoTabela.children).indexOf(tr)
                cont-=1
                lista_material.splice(index, 1)
                lista_quantidade.splice(index, 1)

                document.getElementById("lista_materiais_json").value = JSON.stringify(lista_material)
                document.getElementById("lista_quantidades_json").value = JSON.stringify(lista_quantidade)
                document.getElementById("total_contador").value = cont
                tr.remove()
            })

            corpoTabela.appendChild(tr)
            if (totalContador) totalContador.value = cont

            input_quantidade.value = ""
        }
    }
}






function ver_index(id, nome, curativos, infantarios, salvamentos, total){
    index.style.display = "block"
    console.log(1)
    if (ut_id) ut_id.textContent = id || ""
    if (ut_nome) ut_nome.textContent = nome || "bahia"
    if (ut_cur) ut_cur.textContent = curativos || ""
    if (ut_inf) ut_inf.textContent = infantarios || ""
    if (ut_sal) ut_sal.textContent = salvamentos || ""
    if (ut_tot) ut_tot.textContent = total || ""
}


if (reg1 && reg2 && reg3) {
    reg1.addEventListener("click",function(){
        curativos_s.style.display = "block"
        infantarios_s.style.display = "none"
        salvamentos_s.style.display = "none"
    })
    reg2.addEventListener("click",function(){
        curativos_s.style.display = "none"
        infantarios_s.style.display = "block"
        salvamentos_s.style.display = "none"
    })
    reg3.addEventListener("click",function(){
        curativos_s.style.display = "none"
        infantarios_s.style.display = "none"
        salvamentos_s.style.display = "block"
    })
}




function selecionacaixa1(id, praia, genero, idade, resumo, materiaisJson, hora) {
    document.getElementById('curativo-id').value = id;
    document.getElementById('praia-curativo').value = praia;
    document.getElementById('curativo-genero').value = genero;
    document.getElementById('curativo-idade').value = idade;
    document.getElementById('curativo-resumo').value = resumo;
    document.getElementById('curativo-hora').value = hora;

  
    document.querySelectorAll('.item-checkbox input[type="checkbox"]').forEach(cb => {
        cb.checked = false;
        toggleQuantidadeEdit(cb.value);
    });

  
    if (materiaisJson) {
        try {
            const listaMateriais = JSON.parse(materiaisJson);
            listaMateriais.forEach(item => {
                const cb = document.getElementById('mat_edit_' + item.material);
                const qtdInput = document.getElementById('qtd_edit_' + item.material);
                
                if (cb) {
                    cb.checked = true;
                    if (qtdInput) {
                        qtdInput.style.display = 'inline-block';
                        qtdInput.value = item.quantidade;
                    }
                }
            });
        } catch (e) {
            console.error("Erro ao carregar materiais no modal:", e);
        }
    }

    document.getElementById('caixac').style.display = 'block';
}

function selecionacaixa2(id, praia, nome, criancas, educadores, frequencia, periodo) {
    if (!ci) return;
    if (infantarioId) infantarioId.value = id || "";
    if (infantarioPraia) infantarioPraia.value = praia || "";
    if (infantarioNome) infantarioNome.value = nome || "";
    if (infantarioCriancas) infantarioCriancas.value = criancas || "";
    if (infantarioEducadores) infantarioEducadores.value = educadores || "";
    if (infantarioFrequencia) infantarioFrequencia.value = frequencia || "";
    if (infantarioPeriodo) infantarioPeriodo.value = periodo || "";
    if (cc) cc.style.display = "none";
    if (cs) cs.style.display = "none";
    ci.style.display = "block";
}

let lista_material_edit = []
let lista_quantidade_edit = []
let cont_edit = 0

function listasEdit() {
    const select_material = document.getElementById("material-curativo-edit")
    const input_quantidade = document.getElementById("material_quantidade_edit")

    if (select_material.reportValidity() && input_quantidade.reportValidity()) {
        const nome = select_material.value.trim()
        const qtd = input_quantidade.value.trim()
        adicionarLinhaMaterialEdit(nome, qtd)
        input_quantidade.value = ""
    }
}

function adicionarLinhaMaterialEdit(nome, qtd) {
    const corpoTabela = document.getElementById("lista_materiais_corpo_edit")

    lista_material_edit.push(nome)
    lista_quantidade_edit.push(qtd)

    document.getElementById("lista_materiais_json_edit").value = JSON.stringify(lista_material_edit)
    document.getElementById("lista_quantidades_json_edit").value = JSON.stringify(lista_quantidade_edit)

    const tr = document.createElement("tr")
    tr.innerHTML = `
        <td>${nome} (Qtd: ${qtd})</td>
        <td class="text-end">
            <button type="button" class="btn-admin btn-admin-sm">Eliminar</button>
        </td>
    `
    cont_edit += 1

    tr.querySelector("button").addEventListener("click", function() {
        const index = Array.from(corpoTabela.children).indexOf(tr)
        cont_edit -= 1
        lista_material_edit.splice(index, 1)
        lista_quantidade_edit.splice(index, 1)

        document.getElementById("lista_materiais_json_edit").value = JSON.stringify(lista_material_edit)
        document.getElementById("lista_quantidades_json_edit").value = JSON.stringify(lista_quantidade_edit)
        document.getElementById("total_contador_edit").value = cont_edit
        tr.remove()
    })

    corpoTabela.appendChild(tr)
    document.getElementById("total_contador_edit").value = cont_edit
}

function carregarMateriaisEdit(materiaisJson) {
    lista_material_edit = []
    lista_quantidade_edit = []
    cont_edit = 0
    const corpoTabela = document.getElementById("lista_materiais_corpo_edit")
    if (corpoTabela) corpoTabela.innerHTML = ""

    let lista = []
    try {
        lista = JSON.parse(materiaisJson || "[]")
    } catch (e) {
        lista = []
    }

    lista.forEach(item => adicionarLinhaMaterialEdit(item.material, item.quantidade))
}
function toggleQuantidadeEdit(nomeMaterial) {
    const cb = document.getElementById('mat_edit_' + nomeMaterial);
    const qtdInput = document.getElementById('qtd_edit_' + nomeMaterial);
    if (!cb || !qtdInput) return;

    if (cb.checked) {
        qtdInput.style.display = 'inline-block';
        if (!qtdInput.value || qtdInput.value <= 0) qtdInput.value = 1;
    } else {
        qtdInput.style.display = 'none';
        qtdInput.value = '';
    }
}

function selecionacaixa1(id, praia, genero, idade, resumo, materiaisJson, hora) {
    document.getElementById('curativo-id').value = id;
    document.getElementById('praia-curativo').value = praia;
    document.getElementById('curativo-genero').value = genero;
    document.getElementById('curativo-idade').value = idade;
    document.getElementById('curativo-resumo').value = resumo;
    document.getElementById('curativo-hora').value = hora;

    const modal = document.getElementById('caixac');
    const checkboxes = modal.querySelectorAll('input[type="checkbox"][name="materiais[]"]');
    
    checkboxes.forEach(cb => {
        cb.checked = false;
        const qtdInput = document.getElementById('qtd_edit_' + cb.value);
        if (qtdInput) {
            qtdInput.value = '';
            qtdInput.style.display = 'none';
        }
    });

    if (materiaisJson) {
        try {
            const lista = typeof materiaisJson === 'string' ? JSON.parse(materiaisJson) : materiaisJson;
            
            if (Array.isArray(lista)) {
                lista.forEach(item => {
                    const cb = document.getElementById('mat_edit_' + item.material);
                    const qtdInput = document.getElementById('qtd_edit_' + item.material);
                    
                    if (cb) {
                        cb.checked = true;
                        if (qtdInput) {
                            qtdInput.style.display = 'inline-block';
                            qtdInput.value = item.quantidade;
                        }
                    }
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    modal.style.display = 'block';
}
function selecionacaixa3(id, praia, genero, idade, hora, descricao){
    if (!cs) return
    if (salvamentoId) salvamentoId.value = id || ""
    if (salvamentoPraia) salvamentoPraia.value = praia || "Bahia"
    if (salvamentoGenero) salvamentoGenero.value = genero || "M"
    if (salvamentoIdade) salvamentoIdade.value = idade || ""
    if (salvamentoHora) salvamentoHora.value = hora || ""
    if (salvamentoDescricao) salvamentoDescricao.value = descricao || ""
    cc.style.display = "none"
    ci.style.display = "none"
    cs.style.display = "block"
}

function fecharcaixa(){
    if (cc) cc.style.display = "none"
    if (ci) ci.style.display = "none"
    if (cs) cs.style.display = "none"
    if (index) index.style.display = "none"
}