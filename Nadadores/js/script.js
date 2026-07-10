console.log(5)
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
const curativoMaterial = document.getElementById("curativo-material")
const infantarioId = document.getElementById("infantario-id")
const infantarioNome = document.getElementById("infantario-nome")
const infantarioCriancas = document.getElementById("infantario-criancas")
const infantarioEducadores = document.getElementById("infantario-educadores")
const infantarioFrequencia = document.getElementById("frequencia-infantario")
const infantarioPeriodoInicio = document.getElementById("infantario-periodo-inicio")
const infantarioPeriodoFim = document.getElementById("infantario-periodo-fim")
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

function selecionacaixa1(id, praia, genero, idade, resumo, material){
    if (!cc) return
    if (curativoId) curativoId.value = id || ""
    if (curativoPraia) curativoPraia.value = praia || "Bahia"
    if (curativoGenero) curativoGenero.value = genero || "M"
    if (curativoIdade) curativoIdade.value = idade || ""
    if (curativoResumo) curativoResumo.value = resumo || ""
    if (curativoMaterial) curativoMaterial.value = material || ""
    cc.style.display = "block"
    ci.style.display = "none"
    cs.style.display = "none"
}
function selecionacaixa2(id, praia, nome, criancas, educadores, frequencia, periodo){
    if (!ci) return
    if (infantarioId) infantarioId.value = id || ""
    if (infantarioPraia) infantarioPraia.value = praia || "Bahia"
    if (infantarioNome) infantarioNome.value = nome || ""
    if (infantarioCriancas) infantarioCriancas.value = criancas || ""
    if (infantarioEducadores) infantarioEducadores.value = educadores || ""
    if (infantarioFrequencia) infantarioFrequencia.value = frequencia || "Mensalmente"

    const partes = (periodo || "").split("-")
    if (infantarioPeriodoInicio) infantarioPeriodoInicio.value = partes[0] || ""
    if (infantarioPeriodoFim) infantarioPeriodoFim.value = partes[1] || ""

    cc.style.display = "none"
    ci.style.display = "block"
    cs.style.display = "none"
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
